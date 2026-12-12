<?php

namespace App\Http\Controllers;

use App\Models\{Attendance, AttendanceSession, AuditLog};
use Illuminate\Http\Request;

class ScanController extends Controller
{
    public function show(Request $r)
    {
        $session = AttendanceSession::with('course')->find($r->s);
        return view('scan', ['session' => $session, 'code' => $r->c]);
    }

    public function store(Request $r)
    {
        $u = auth()->user();
        $r->validate(['session_id' => 'required|exists:attendance_sessions,id', 'code' => 'required|digits:6']);
        $s = AttendanceSession::with('course')->findOrFail($r->session_id);

        $fail = fn (string $msg, string $log = 'checkin_rejected') => tap(back()->withErrors(['code' => $msg])->withInput(),
            fn () => AuditLog::record($log, "session {$s->id}: $msg"));

        if (!$s->acceptsNow()) return $fail(__('វគ្គនេះបានបិទ ឬផុតម៉ោងកត់វត្តមានហើយ'));
        if (!$s->course->students()->where('users.id', $u->id)->exists()) return $fail(__('អ្នកមិនបានចុះឈ្មោះក្នុងមុខវិជ្ជានេះទេ'));
        if (!$s->validCode($r->code)) return $fail(__('កូដមិនត្រឹមត្រូវ ឬផុតកំណត់ សូមស្កែនម្តងទៀត'));
        if (Attendance::where(['session_id' => $s->id, 'user_id' => $u->id])->whereIn('status', ['present', 'late'])->exists()) {
            return redirect('/dashboard')->with('ok', __('អ្នកបានកត់វត្តមានរួចហើយ'));
        }

        // Network restriction
        $prefixes = config('attendance.allowed_ip_prefixes');
        if ($prefixes && !collect($prefixes)->contains(fn ($p) => str_starts_with($r->ip(), $p))) {
            return $fail(__('សូមភ្ជាប់ Wi-Fi របស់សាកលវិទ្យាល័យ'), 'proxy_suspect_ip');
        }

        // Geofence
        $distance = null;
        if ($s->lat !== null && $s->radius) {
            if (!$r->filled(['lat', 'lng'])) return $fail(__('សូមអនុញ្ញាតឲ្យប្រើទីតាំង (Location) ដើម្បីកត់វត្តមាន'));
            $distance = $this->haversine((float) $s->lat, (float) $s->lng, (float) $r->lat, (float) $r->lng);
            if ($distance > $s->radius) return $fail(__('អ្នកនៅឆ្ងាយពីថ្នាក់រៀន (:distance ម៉ែត្រ)', ['distance' => $distance]), 'proxy_suspect_geo');
        }

        // Device binding: 1 account = 1 device; 1 device = 1 student per session
        $device = $r->filled('fp') ? hash('sha256', $r->fp.'|'.$r->userAgent()) : null;
        if (config('attendance.device_binding') && $device) {
            if ($u->device_hash && !hash_equals($u->device_hash, $device)) {
                return $fail(__('ឧបករណ៍នេះមិនត្រូវនឹងគណនីរបស់អ្នកទេ សូមទាក់ទងអ្នកគ្រប់គ្រង'), 'proxy_suspect_device');
            }
            $shared = Attendance::where('session_id', $s->id)->where('device_hash', $device)->where('user_id', '!=', $u->id)->exists();
            if ($shared) return $fail(__('ឧបករណ៍នេះត្រូវបានប្រើកត់វត្តមានឲ្យអ្នកផ្សេងរួចហើយ'), 'proxy_suspect_shared_device');
            if (!$u->device_hash) $u->update(['device_hash' => $device]);
        }

        $late = now()->greaterThan($s->starts_at->copy()->addMinutes($s->late_after));
        Attendance::updateOrCreate(['session_id' => $s->id, 'user_id' => $u->id], [
            'status' => $late ? 'late' : 'present', 'method' => 'qr', 'ip' => $r->ip(),
            'device_hash' => $device, 'distance' => $distance, 'checked_at' => now(), 'note' => null,
        ]);
        AuditLog::record('checkin', "session {$s->id} ".($late ? 'late' : 'present'));

        return redirect('/dashboard')->with('ok', $late ? __('បានកត់វត្តមាន (យឺត)') : __('បានកត់វត្តមានដោយជោគជ័យ ✓'));
    }

    private function haversine(float $la1, float $lo1, float $la2, float $lo2): int
    {
        $r = 6371000;
        $a = sin(deg2rad($la2 - $la1) / 2) ** 2 + cos(deg2rad($la1)) * cos(deg2rad($la2)) * sin(deg2rad($lo2 - $lo1) / 2) ** 2;
        return (int) round(2 * $r * asin(sqrt($a)));
    }
}
