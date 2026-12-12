<?php

namespace App\Http\Controllers;

use App\Models\{Attendance, AttendanceSession, AuditLog, Course, LeaveRequest, StaffAttendance, User};
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ApiController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if (!Auth::attempt($credentials, $request->boolean('remember'))) {
            AuditLog::record('login_failed', $request->email);
            return response()->json(['message' => 'Invalid email or password.'], 401);
        }

        $request->session()->regenerate();
        AuditLog::record('login');
        $user = Auth::user();
        $token = $user->createToken('api')->plainTextToken;

        return response()->json([
            'message' => 'Login successful.',
            'user' => $user,
            'token' => $token,
        ]);
    }

    public function logout(Request $request)
    {
        AuditLog::record('logout');
        if ($request->user()?->currentAccessToken() instanceof \Laravel\Sanctum\PersonalAccessToken) {
            $request->user()->currentAccessToken()->delete();
        }
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Logout successful.']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }

    public function dashboard()
    {
        $user = auth()->user();

        if ($user->isStudent()) {
            $courses = $user->enrolled()->with('lecturer')->get()
                ->each(fn ($course) => $course->rate = $course->rateFor($user->id));
            $open = AttendanceSession::with('course')->where('is_open', true)
                ->whereIn('course_id', $courses->pluck('id'))->where('ends_at', '>=', now())->get();
            $recent = Attendance::with('session.course')->where('user_id', $user->id)->latest('updated_at')->limit(8)->get();
            return response()->json(compact('courses', 'open', 'recent'));
        }

        if ($user->isLecturer()) {
            $courses = $user->taught()->withCount('students')->get();
            $open = AttendanceSession::with('course')->where('is_open', true)
                ->whereIn('course_id', $courses->pluck('id'))->get();
            $pending = LeaveRequest::where('status', 'pending')
                ->whereIn('course_id', $courses->pluck('id'))->count();
            return response()->json(compact('courses', 'open', 'pending'));
        }

        $days = collect(range(6, 0))->map(function ($i) {
            $day = Carbon::today()->subDays($i);
            return [
                'label' => $day->format('d/m'),
                'n' => Attendance::whereDate('checked_at', $day)
                    ->whereIn('status', ['present', 'late'])->count(),
            ];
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

        return response()->json(compact('days', 'stats', 'open'));
    }

    public function courses()
    {
        $user = auth()->user();
        $query = Course::with('lecturer')->withCount('students');
        if ($user->isLecturer()) {
            $query->where('lecturer_id', $user->id);
        } elseif ($user->isStudent()) {
            $query->whereIn('id', $user->enrolled()->pluck('courses.id'));
        } elseif ($user->isDean() || $user->isViceDean()) {
            $query->where('faculty', $user->faculty);
        }

        return response()->json(['courses' => $query->orderBy('code')->get()]);
    }

    public function nextCourseCode(Request $request)
    {
        $faculty = (string) $request->query('faculty');
        abort_unless(array_key_exists($faculty, Course::FACULTY_PREFIXES), 422);

        return response()->json(['code' => Course::nextCode($faculty)]);
    }

    public function course(Course $course)
    {
        CourseController::authorizeCourse($course);
        $course->load('lecturer', 'students');
        $sessions = $course->sessions()->withCount([
            'attendances as present_count' => fn ($query) =>
                $query->whereIn('status', ['present', 'late']),
        ])->get();

        return response()->json(compact('course', 'sessions'));
    }

    public function createCourse(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:150',
            'lecturer_id' => 'required|exists:users,id',
            'room' => 'nullable|string|max:60',
            'semester' => 'nullable|string|max:60',
            'start_date' => 'required|date',
            'day_of_week' => 'required|integer|between:0,6',
            'faculty' => 'required|string|max:150',
            'major' => 'required|string|max:180',
            'shift' => 'required|in:morning,afternoon,evening',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'total_weeks' => 'required|integer|in:15,16',
        ]);
        abort_unless(in_array($data['faculty'], User::FACULTIES, true), 422);
        abort_unless(in_array($data['major'], User::MAJOR_GROUPS[$data['faculty']] ?? [], true), 422);

        $data['code'] = Course::nextCode($data['faculty']);
        $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
        $data['schedule'] = $days[(int) $data['day_of_week']].' '.$data['start_time'].'-'.$data['end_time'];
        $course = Course::create($data);
        AuditLog::record('course_created', $course->code);

        return response()->json(['course' => $course->load('lecturer')], 201);
    }

    public function deleteCourse(Course $course)
    {
        AuditLog::record('course_deleted', $course->code);
        $course->delete();

        return response()->json(['message' => 'Course deleted.']);
    }

    public function enroll(Request $request, Course $course)
    {
        $data = $request->validate([
            'student_ids' => 'required|array|min:1|max:30',
            'student_ids.*' => 'required|integer|distinct|exists:users,id',
        ]);
        $ids = collect($data['student_ids'])->map(fn ($id) => (int) $id)->unique();
        $validIds = User::where('role', 'student')->whereIn('id', $ids)->pluck('id');
        $remaining = max(0, 30 - $course->students()->count());
        abort_if($validIds->isEmpty(), 422, 'No valid students selected.');
        abort_if($validIds->count() > $remaining, 422, 'Course capacity exceeded.');

        $course->students()->syncWithoutDetaching($validIds->all());
        AuditLog::record('students_enrolled', "{$validIds->count()} users -> {$course->code}");

        return response()->json([
            'message' => 'Students enrolled.',
            'count' => $validIds->count(),
        ]);
    }

    public function createSession(Request $request, Course $course)
    {
        CourseController::authorizeCourse($course);
        $data = $request->validate([
            'week_number' => 'required|integer|between:1,'.max(15, (int) $course->total_weeks),
            'late_after' => 'required|integer|min:0|max:120',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'radius' => 'nullable|integer|min:20|max:5000',
        ]);
        abort_unless($data['week_number'] <= $course->total_weeks, 422);
        abort_if($course->sessions()->where('is_open', true)->exists(), 422, 'A session is already open.');

        $startsAt = now();
        $duration = 90;
        if ($course->start_time && $course->end_time) {
            $startTime = now()->copy()->setTimeFromTimeString($course->start_time);
            $endTime = now()->copy()->setTimeFromTimeString($course->end_time);
            $duration = max(10, (int) $startTime->diffInMinutes($endTime));
        }
        $values = [
            'week_number' => (int) $data['week_number'],
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes($duration),
            'late_after' => $data['late_after'],
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
            'radius' => $data['radius'] ?? null,
            'is_open' => true,
        ];
        $session = $course->sessions()->updateOrCreate(
            ['week_number' => (int) $data['week_number']],
            $values + ['title' => 'Week '.$data['week_number']]
        );
        AuditLog::record('session_opened', "{$course->code} #{$session->id}");

        return response()->json(['session' => $session->load('course')], 201);
    }

    public function sessionFeed(AttendanceSession $session)
    {
        CourseController::authorizeCourse($session->course);
        $rows = $session->attendances()->with('user:id,name,code')->latest('updated_at')->get()
            ->map(fn ($attendance) => [
                'id' => $attendance->user_id,
                'name' => $attendance->user->name,
                'code' => $attendance->user->code,
                'status' => $attendance->status,
                'label' => $attendance->label(),
                'time' => optional($attendance->checked_at)->format('H:i:s'),
            ]);

        return response()->json([
            'open' => $session->is_open && $session->ends_at->isFuture(),
            'code' => $session->currentCode(),
            'left' => $session->secondsLeft(),
            'step' => AttendanceSession::step(),
            'rows' => $rows,
        ]);
    }

    public function markAttendance(Request $request, AttendanceSession $session)
    {
        CourseController::authorizeCourse($session->course);
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'status' => 'required|in:present,late,permission,absent',
            'note' => 'nullable|string|max:200',
        ]);
        abort_unless($session->course->students()->where('users.id', $data['user_id'])->exists(), 422);

        $attendance = Attendance::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $data['user_id']],
            [
                'status' => $data['status'],
                'method' => 'manual',
                'note' => $data['note'] ?? null,
                'checked_at' => now(),
                'ip' => $request->ip(),
            ]
        );
        AuditLog::record('attendance_edited', "session {$session->id} user {$data['user_id']}");

        return response()->json(['attendance' => $attendance]);
    }

    public function markAllPresent(Request $request, AttendanceSession $session)
    {
        CourseController::authorizeCourse($session->course);
        $count = DB::transaction(function () use ($session, $request) {
            $now = now();
            $count = 0;
            $session->course->students()->select('users.id')->chunkById(100, function ($students) use (&$count, $session, $request, $now) {
                $rows = $students->map(fn ($student) => [
                    'session_id' => $session->id,
                    'user_id' => $student->id,
                    'status' => 'present',
                    'method' => 'manual',
                    'note' => null,
                    'ip' => $request->ip(),
                    'checked_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                Attendance::upsert($rows->all(), ['session_id', 'user_id'], ['status', 'method', 'note', 'ip', 'checked_at', 'updated_at']);
                $count += $rows->count();
            }, 'users.id');
            return $count;
        });
        AuditLog::record('attendance_bulk_marked', "session {$session->id}: {$count} students marked present");

        return response()->json(['count' => $count]);
    }

    public function closeSession(AttendanceSession $session)
    {
        CourseController::authorizeCourse($session->course);
        if ($session->is_open) {
            $date = $session->starts_at->toDateString();
            foreach ($session->course->students as $student) {
                if ($session->attendances()->where('user_id', $student->id)->exists()) {
                    continue;
                }
                $excused = LeaveRequest::where('user_id', $student->id)->where('status', 'approved')
                    ->where(fn ($query) => $query->whereNull('course_id')->orWhere('course_id', $session->course_id))
                    ->whereDate('date_from', '<=', $date)->whereDate('date_to', '>=', $date)->exists();
                Attendance::create([
                    'session_id' => $session->id,
                    'user_id' => $student->id,
                    'status' => $excused ? 'permission' : 'absent',
                    'method' => 'auto',
                    'checked_at' => now(),
                ]);
            }
            $session->update(['is_open' => false, 'ends_at' => now()]);
            AuditLog::record('session_closed', "#{$session->id}");
        }

        return response()->json(['session' => $session->fresh()]);
    }

    public function checkIn(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'session_id' => 'required|exists:attendance_sessions,id',
            'code' => 'required|digits:6',
            'lat' => 'nullable|numeric',
            'lng' => 'nullable|numeric',
            'fp' => 'nullable|string|max:255',
        ]);
        $session = AttendanceSession::with('course')->findOrFail($data['session_id']);

        abort_unless($session->acceptsNow(), 422, 'Session closed or check-in time expired.');
        abort_unless($session->course->students()->where('users.id', $user->id)->exists(), 422, 'Student is not enrolled.');
        abort_unless($session->validCode($data['code']), 422, 'Code is invalid or expired.');

        $existing = Attendance::where(['session_id' => $session->id, 'user_id' => $user->id])
            ->whereIn('status', ['present', 'late'])->exists();
        abort_if($existing, 409, 'Attendance already recorded.');

        $prefixes = config('attendance.allowed_ip_prefixes');
        abort_if($prefixes && !collect($prefixes)->contains(fn ($prefix) => str_starts_with($request->ip(), $prefix)),
            422, 'Please connect to the university Wi-Fi.');

        $distance = null;
        if ($session->lat !== null && $session->radius) {
            abort_unless($request->filled(['lat', 'lng']), 422, 'Location is required.');
            $distance = $this->haversine((float) $session->lat, (float) $session->lng, (float) $data['lat'], (float) $data['lng']);
            abort_if($distance > $session->radius, 422, "You are {$distance} meters away.");
        }

        $device = $request->filled('fp') ? hash('sha256', $data['fp'].'|'.$request->userAgent()) : null;
        if (config('attendance.device_binding') && $device) {
            abort_if($user->device_hash && !hash_equals($user->device_hash, $device), 422, 'Device does not match this account.');
            abort_if(Attendance::where('session_id', $session->id)->where('device_hash', $device)->where('user_id', '!=', $user->id)->exists(),
                422, 'Device is already used by another student.');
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

        return response()->json(['attendance' => $attendance, 'status' => $attendance->status], 201);
    }

    private function haversine(float $la1, float $lo1, float $la2, float $lo2): int
    {
        $r = 6371000;
        $a = sin(deg2rad($la2 - $la1) / 2) ** 2
            + cos(deg2rad($la1)) * cos(deg2rad($la2))
            * sin(deg2rad($lo2 - $lo1) / 2) ** 2;
        return (int) round(2 * $r * asin(sqrt($a)));
    }

    public function leaves()
    {
        $user = auth()->user();
        $query = LeaveRequest::with('user', 'course')->latest();
        if ($user->isLecturer()) {
            $query->where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('course_id', $user->taught()->pluck('id')));
        } elseif ($user->isDean() || $user->isViceDean()) {
            $query->where('status', 'pending');
        } elseif (!$user->isAdmin()) {
            $query->where('user_id', $user->id);
        }

        $leaves = $query->get();
        if ($user->isDean() || $user->isViceDean()) {
            $leaves = $leaves->filter(fn ($leave) => (int) $leave->date_from->diffInDays($leave->date_to) + 1 <= 2)->values();
        }

        return response()->json(['leaves' => $leaves]);
    }

    public function createLeave(Request $request)
    {
        $user = auth()->user();
        $data = $request->validate([
            'course_id' => ($user->isStudent() ? 'required' : 'nullable').'|exists:courses,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date|after_or_equal:date_from',
            'reason' => 'required|string|max:500',
        ]);
        $duration = (int) now()->parse($data['date_from'])->diffInDays(now()->parse($data['date_to'])) + 1;
        $status = $duration > 2 ? 'pending_admin' : 'pending';
        $leave = LeaveRequest::create($data + ['user_id' => $user->id, 'status' => $status]);
        AuditLog::record($status === 'pending_admin' ? 'leave_escalated' : 'leave_requested');

        return response()->json(['leave' => $leave], 201);
    }

    public function reviewLeave(Request $request, LeaveRequest $leave)
    {
        $user = auth()->user();
        $duration = (int) $leave->date_from->diffInDays($leave->date_to) + 1;
        $isDean = ($user->isDean() || $user->isViceDean()) && $duration <= 2 && $leave->status === 'pending';
        $isAdmin = $user->isAdmin() && in_array($leave->status, ['pending', 'pending_admin'], true);
        $isLecturer = $user->isLecturer() && $leave->course && $leave->course->lecturer_id === $user->id
            && $duration <= 2 && $leave->status === 'pending';
        abort_unless($isAdmin || $isDean || $isLecturer, 403);

        $data = $request->validate(['decision' => 'required|in:approved,rejected']);
        $leave->update(['status' => $data['decision'], 'reviewed_by' => $user->id]);
        AuditLog::record('leave_'.$data['decision'], "leave #{$leave->id}");

        return response()->json(['leave' => $leave->fresh()]);
    }

    public function staffAttendance()
    {
        $user = auth()->user();
        $today = StaffAttendance::where(['user_id' => $user->id, 'work_date' => today()])->first();
        $mine = StaffAttendance::where('user_id', $user->id)->latest('work_date')->limit(14)->get();
        $all = $user->isAdmin()
            ? StaffAttendance::with('user')->whereDate('work_date', today())->orderBy('check_in')->get()
            : collect();

        return response()->json(compact('today', 'mine', 'all'));
    }

    public function staffCheckIn(Request $request)
    {
        $record = StaffAttendance::firstOrCreate(
            ['user_id' => auth()->id(), 'work_date' => today()],
            ['ip' => $request->ip()]
        );
        abort_if((bool) $record->check_in, 409, 'Already checked in today.');
        $record->update(['check_in' => now(), 'ip' => $request->ip()]);
        AuditLog::record('staff_in');

        return response()->json(['record' => $record->fresh()]);
    }

    public function staffCheckOut()
    {
        $record = StaffAttendance::where(['user_id' => auth()->id(), 'work_date' => today()])->first();
        abort_unless($record && $record->check_in, 422, 'Check in first.');
        abort_if((bool) $record->check_out, 409, 'Already checked out today.');
        $record->update(['check_out' => now()]);
        AuditLog::record('staff_out');

        return response()->json(['record' => $record->fresh()]);
    }

    public function users()
    {
        return response()->json([
            'users' => User::orderBy('role')->orderBy('name')->get(),
        ]);
    }

    public function createUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,dean,vice_dean,lecturer,student,staff',
            'faculty' => 'nullable|string|max:150',
            'major' => 'nullable|string|max:180',
            'code' => 'nullable|string|max:30',
        ]);
        $data['code'] = $data['code'] ?: User::nextCodeForRole($data['role']);
        $user = User::create($data);
        AuditLog::record('user_created', $user->code);

        return response()->json(['user' => $user], 201);
    }
}
