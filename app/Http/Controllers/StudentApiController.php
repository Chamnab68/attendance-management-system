<?php

namespace App\Http\Controllers;

use App\Http\Resources\AttendanceResource;
use App\Http\Resources\LeaveRequestResource;
use App\Models\Attendance;
use App\Models\AttendanceSession;
use App\Models\AuditLog;
use App\Models\LeaveRequest;
use App\Services\CheckInException;
use App\Services\CheckInService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class StudentApiController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        if (!Auth::attempt($credentials)) {
            AuditLog::record('login_failed', $request->email);
            return response()->json([
                'message' => 'អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ',
                'errors' => ['email' => ['អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ']],
            ], 422);
        }

        $request->session()->regenerate();
        $user = $request->user();
        if (!$user->isStudent()) {
            Auth::logout();
            return response()->json([
                'message' => 'គណនីនេះមិនមែននិស្សិតទេ',
                'errors' => ['email' => ['គណនីនេះមិនមែននិស្សិតទេ']],
            ], 403);
        }
        AuditLog::record('login');
        $token = $user->createToken('beltei-student-app', ['role:'.$user->role], now()->addHours(12))->plainTextToken;

        return response()->json([
            'message' => 'ចូលប្រព័ន្ធដោយជោគជ័យ',
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        AuditLog::record('logout');
        $request->user()->currentAccessToken()?->delete();
        return response()->json(['message' => 'បានចាកចេញដោយជោគជ័យ']);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user()]);
    }

    public function home(Request $request)
    {
        $user = $request->user();
        $courses = $this->courseRows($user);
        $open = $this->openSessionRows($user);
        $recent = Attendance::with('session.course')
            ->where('user_id', $user->id)
            ->latest('checked_at')
            ->limit(8)
            ->get();

        return response()->json(['courses' => $courses, 'open' => $open, 'recent' => $recent]);
    }

    public function courses(Request $request)
    {
        return response()->json(['courses' => $this->courseRows($request->user())]);
    }

    public function history(Request $request)
    {
        $request->validate(['course_id' => ['nullable', 'integer', 'exists:courses,id']]);
        $user = $request->user();
        $query = Attendance::with('session.course')
            ->where('user_id', $user->id)
            ->latest('checked_at');

        if ($request->filled('course_id')) {
            $courseId = (int) $request->course_id;
            abort_unless($user->enrolled()->where('courses.id', $courseId)->exists(), 403, 'អ្នកមិនបានចុះឈ្មោះក្នុងមុខវិជ្ជានេះទេ');
            $query->whereHas('session', fn ($q) => $q->where('course_id', $courseId));
        }

        return response()->json(['records' => AttendanceResource::collection($query->get())->resolve()]);
    }

    public function openSessionsApi(Request $request)
    {
        return response()->json(['sessions' => $this->openSessionRows($request->user())]);
    }

    public function checkIn(Request $request, CheckInService $service)
    {
        $data = $request->validate([
            'session_id' => ['required', 'integer', 'exists:attendance_sessions,id'],
            'code' => ['required', 'digits:6'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'fp' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $attendance = $service->checkIn($request, $request->user(), $data);
            $message = $attendance->status === 'late'
                ? __('បានកត់វត្តមាន (យឺត)')
                : __('បានកត់វត្តមានដោយជោគជ័យ ✓');
            return response()->json(['attendance' => $attendance, 'status' => $attendance->status, 'message' => $message], 201);
        } catch (CheckInException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'errors' => ['code' => [$e->getMessage()]],
            ], $e->status);
        }
    }

    public function leaves(Request $request)
    {
        $leaves = LeaveRequest::with('course')
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();
        return response()->json(['leaves' => LeaveRequestResource::collection($leaves)->resolve()]);
    }

    public function createLeave(Request $request)
    {
        $data = $request->validate([
            'course_id' => ['required', 'integer', 'exists:courses,id'],
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        abort_unless($request->user()->enrolled()->where('courses.id', $data['course_id'])->exists(), 403, 'អ្នកមិនបានចុះឈ្មោះក្នុងមុខវិជ្ជានេះទេ');

        $duration = (int) now()->parse($data['date_from'])->diffInDays(now()->parse($data['date_to'])) + 1;
        $leave = LeaveRequest::create([
            ...$data,
            'user_id' => $request->user()->id,
            'status' => $duration > 2 ? 'pending_admin' : 'pending',
        ]);
        AuditLog::record($leave->status === 'pending_admin' ? 'leave_escalated' : 'leave_requested');

        return response()->json([
            'leave' => (new LeaveRequestResource($leave->load('course')))->resolve(),
            'message' => 'បានផ្ញើសំណើច្បាប់',
        ], 201);
    }

    private function courseRows($user)
    {
        return $user->enrolled()->with('lecturer')->get()->map(function ($course) use ($user) {
            $course->rate = $course->rateFor($user->id);
            return $course;
        })->values();
    }

    private function openSessionRows($user)
    {
        $courseIds = $user->enrolled()->pluck('courses.id');
        return AttendanceSession::with('course')
            ->where('is_open', true)
            ->whereIn('course_id', $courseIds)
            ->where('ends_at', '>=', now())
            ->orderBy('starts_at')
            ->get();
    }
}
