<?php

namespace App\Http\Controllers;

use App\Models\{Attendance, AttendanceSession, AuditLog};
use App\Services\CheckInException;
use App\Services\CheckInService;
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
        try {
            $attendance = app(CheckInService::class)->checkIn($r, $u, $r->only(['session_id', 'code', 'lat', 'lng', 'fp']));
        } catch (CheckInException $e) {
            AuditLog::record($e->auditAction, "session {$s->id}: {$e->getMessage()}");
            return back()->withErrors(['code' => $e->getMessage()])->withInput();
        }

        $message = $attendance->status === 'late'
            ? __('បានកត់វត្តមាន (យឺត)')
            : __('បានកត់វត្តមានដោយជោគជ័យ ✓');
        return redirect('/dashboard')->with('ok', $message);
    }

    private function haversine(float $la1, float $lo1, float $la2, float $lo2): int
    {
        $r = 6371000;
        $a = sin(deg2rad($la2 - $la1) / 2) ** 2 + cos(deg2rad($la1)) * cos(deg2rad($la2)) * sin(deg2rad($lo2 - $lo1) / 2) ** 2;
        return (int) round(2 * $r * asin(sqrt($a)));
    }
}
