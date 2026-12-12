<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use RuntimeException;

class CheckInException extends RuntimeException
{
    public function __construct(public string $apiMessage, public string $auditAction = 'checkin_rejected', public int $status = 422)
    {
        parent::__construct($apiMessage);
    }
}

class CheckInService
{
    public function checkIn(Request $request, User $user, array $data): Attendance
    {
        $session = AttendanceSession::with('course')->findOrFail($data['session_id']);

        if (!$session->acceptsNow()) {
            throw new CheckInException(__('វគ្គនេះបានបិទ ឬផុតម៉ោងកត់វត្តមានហើយ'));
        }
        if (!$session->course->students()->where('users.id', $user->id)->exists()) {
            throw new CheckInException(__('អ្នកមិនបានចុះឈ្មោះក្នុងមុខវិជ្ជានេះទេ'));
        }
        if (!$session->validCode((string) $data['code'])) {
            throw new CheckInException(__('កូដមិនត្រឹមត្រូវ ឬផុតកំណត់ សូមស្កែនម្តងទៀត'));
        }

        $existing = Attendance::where(['session_id' => $session->id, 'user_id' => $user->id])
            ->whereIn('status', ['present', 'late'])
            ->exists();
        if ($existing) {
            throw new CheckInException(__('អ្នកបានកត់វត្តមានរួចហើយ'), 'checkin_rejected', 409);
        }

        $prefixes = config('attendance.allowed_ip_prefixes');
        if ($prefixes && !collect($prefixes)->contains(fn ($prefix) => str_starts_with($request->ip(), $prefix))) {
            AuditLog::record('proxy_suspect_ip', "session {$session->id}: IP restriction");
            throw new CheckInException(__('សូមភ្ជាប់ Wi-Fi របស់សាកលវិទ្យាល័យ'), 'proxy_suspect_ip');
        }

        $distance = null;
        if ($session->lat !== null && $session->radius) {
            if (!$request->filled(['lat', 'lng'])) {
                throw new CheckInException(__('សូមអនុញ្ញាតឲ្យប្រើទីតាំង (Location) ដើម្បីកត់វត្តមាន'));
            }
            $distance = $this->haversine(
                (float) $session->lat,
                (float) $session->lng,
                (float) $data['lat'],
                (float) $data['lng']
            );
            if ($distance > $session->radius) {
                AuditLog::record('proxy_suspect_geo', "session {$session->id}: {$distance} meters");
                throw new CheckInException(
                    __('អ្នកនៅឆ្ងាយពីថ្នាក់រៀន (:distance ម៉ែត្រ)', ['distance' => $distance]),
                    'proxy_suspect_geo'
                );
            }
        }

        $device = $request->filled('fp') ? hash('sha256', $data['fp'].'|'.$request->userAgent()) : null;
        if (config('attendance.device_binding') && $device) {
            if ($user->device_hash && !hash_equals($user->device_hash, $device)) {
                AuditLog::record('proxy_suspect_device', "session {$session->id}: wrong device");
                throw new CheckInException(
                    __('ឧបករណ៍នេះមិនត្រូវនឹងគណនីរបស់អ្នកទេ សូមទាក់ទងអ្នកគ្រប់គ្រង'),
                    'proxy_suspect_device'
                );
            }
            $shared = Attendance::where('session_id', $session->id)
                ->where('device_hash', $device)
                ->where('user_id', '!=', $user->id)
                ->exists();
            if ($shared) {
                AuditLog::record('proxy_suspect_shared_device', "session {$session->id}: shared device");
                throw new CheckInException(
                    __('ឧបករណ៍នេះត្រូវបានប្រើកត់វត្តមានឲ្យអ្នកផ្សេងរួចហើយ'),
                    'proxy_suspect_shared_device'
                );
            }
            if (!$user->device_hash) {
                $user->update(['device_hash' => $device]);
            }
        }

        $late = now()->greaterThan($session->starts_at->copy()->addMinutes($session->late_after));
        $attendance = Attendance::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $user->id],
            [
                'status' => $late ? 'late' : 'present',
                'method' => 'qr',
                'ip' => $request->ip(),
                'device_hash' => $device,
                'distance' => $distance,
                'checked_at' => now(),
                'note' => null,
            ]
        );
        AuditLog::record('checkin', "session {$session->id} ".($late ? 'late' : 'present'));

        return $attendance;
    }

    public function haversine(float $la1, float $lo1, float $la2, float $lo2): int
    {
        $r = 6371000;
        $a = sin(deg2rad($la2 - $la1) / 2) ** 2
            + cos(deg2rad($la1)) * cos(deg2rad($la2))
            * sin(deg2rad($lo2 - $lo1) / 2) ** 2;
        return (int) round(2 * $r * asin(sqrt($a)));
    }
}
