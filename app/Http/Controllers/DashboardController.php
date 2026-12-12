<?php

namespace App\Http\Controllers;

use App\Models\{Attendance, AttendanceSession, Course, LeaveRequest, StaffAttendance, User};
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        $data = [];

        if ($u->isStudent()) {
            $courses = $u->enrolled()->with('lecturer')->get()->each(fn ($c) => $c->rate = $c->rateFor($u->id));
            $open = AttendanceSession::with('course')->where('is_open', true)
                ->whereIn('course_id', $courses->pluck('id'))->where('ends_at', '>=', now())->get();
            $recent = Attendance::with('session.course')->where('user_id', $u->id)->latest('updated_at')->limit(8)->get();
            $data = compact('courses', 'open', 'recent');
        } elseif ($u->isLecturer()) {
            $courses = $u->taught()->withCount('students')->get();
            $open = AttendanceSession::with('course')->where('is_open', true)->whereIn('course_id', $courses->pluck('id'))->get();
            $pending = LeaveRequest::where('status', 'pending')->whereIn('course_id', $courses->pluck('id'))->count();
            $data = compact('courses', 'open', 'pending');
        } else {
            $days = collect(range(6, 0))->map(function ($i) {
                $d = Carbon::today()->subDays($i);
                return ['label' => $d->format('d/m'), 'n' => Attendance::whereDate('checked_at', $d)->whereIn('status', ['present', 'late'])->count()];
            });
            $stats = [
                'students' => User::where('role', 'student')->count(),
                'lecturers' => User::where('role', 'lecturer')->count(),
                'courses' => Course::count(),
                'today' => Attendance::whereDate('checked_at', today())->whereIn('status', ['present', 'late'])->count(),
                'staff_in' => StaffAttendance::whereDate('work_date', today())->whereNotNull('check_in')->count(),
                'pending' => LeaveRequest::where('status', 'pending')->count(),
            ];
            $open = AttendanceSession::with('course')->where('is_open', true)->get();
            $data = compact('days', 'stats', 'open');
        }

        return view('dashboard', $data);
    }
}
