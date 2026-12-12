<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, Course, User};
use Illuminate\Http\Request;

class CourseController extends Controller
{
    public function nextCode(Request $r)
    {
        $faculty = (string) $r->query('faculty');
        abort_unless(array_key_exists($faculty, Course::FACULTY_PREFIXES), 422);
        return response()->json(['code' => Course::nextCode($faculty)]);
    }

    public function index()
    {
        $u = auth()->user();
        $q = Course::with('lecturer')->withCount('students');
        if ($u->isLecturer()) $q->where('lecturer_id', $u->id);
        if ($u->isStudent()) $q->whereIn('id', $u->enrolled()->pluck('courses.id'));
        if ($u->isDean() || $u->isViceDean()) {
            $q->where('faculty', $u->faculty);
        }
        $courses = $q->orderBy('code')->get();
        $lecturers = $u->isAdmin() ? User::where('role', 'lecturer')->orderBy('name')->get() : collect();
        return view('admin.courses', compact('courses', 'lecturers'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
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
        abort_unless(in_array($d['faculty'], User::FACULTIES, true), 422, __('មហាវិទ្យាល័យមិនត្រឹមត្រូវ'));
        abort_unless(in_array($d['major'], User::MAJOR_GROUPS[$d['faculty']] ?? [], true), 422, __('ជំនាញមិនស្ថិតនៅក្នុងមហាវិទ្យាល័យដែលបានជ្រើស'));
        $d['code'] = Course::nextCode($d['faculty']);
        $days = [__('អាទិត្យ'), __('ចន្ទ'), __('អង្គារ'), __('ពុធ'), __('ព្រហស្បតិ៍'), __('សុក្រ'), __('សៅរ៍')];
        $d['schedule'] = $days[(int) $d['day_of_week']].' '.$d['start_time'].'-'.$d['end_time'];
        $c = Course::create($d);
        AuditLog::record('course_created', $c->code);
        return back()->with('ok', __('បានបង្កើតមុខវិជ្ជា :code', ['code' => $c->code]));
    }

    public function show(Request $r, Course $course)
    {
        $this->authorizeCourse($course);
        $course->load('lecturer', 'students');
        $sessions = $course->sessions()->withCount(['attendances as present_count' => fn ($q) => $q->whereIn('status', ['present', 'late'])])->get();
        $search = trim((string) $r->query('student_q'));
        $candidates = auth()->user()->isAdmin()
            ? ($search === ''
                ? collect()
                : User::where('role', 'student')
                    ->whereNotIn('id', $course->students->pluck('id'))
                    ->where(fn ($q) => $q
                        ->where('name', 'like', "%$search%")
                        ->orWhere('code', 'like', "%$search%")
                        ->orWhere('email', 'like', "%$search%"))
                    ->orderBy('code')
                    ->paginate(20, ['*'], 'student_page')
                    ->withQueryString())
            : collect();
        return view('admin.course', compact('course', 'sessions', 'candidates'));
    }

    public function enroll(Request $r, Course $course)
    {
        $d = $r->validate([
            'student_ids' => 'required|array|min:1|max:30',
            'student_ids.*' => 'required|integer|distinct|exists:users,id',
        ]);

        $ids = collect($d['student_ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();
        $validIds = User::where('role', 'student')->whereIn('id', $ids)->pluck('id');

        if ($validIds->isEmpty()) {
            return back()->withErrors(['student_ids' => __('សូមជ្រើសរើសនិស្សិតដែលមានសិទ្ធិចុះឈ្មោះ')]);
        }

        $currentCount = $course->students()->count();
        $remaining = max(0, 30 - $currentCount);
        if ($validIds->count() > $remaining) {
            return back()->withErrors([
                'student_ids' => __('ថ្នាក់នេះអាចមានសិស្សត្រឹម 30 នាក់។ នៅសល់ :count នាក់', ['count' => $remaining]),
            ]);
        }

        $course->students()->syncWithoutDetaching($validIds->all());
        AuditLog::record('students_enrolled', "{$validIds->count()} users -> {$course->code}");
        return back()->with('ok', __('បានចុះឈ្មោះនិស្សិត :count នាក់ក្នុងថ្នាក់', ['count' => $validIds->count()]));
    }

    public function unenroll(Course $course, User $user)
    {
        $course->students()->detach($user->id);
        AuditLog::record('unenrolled', "user {$user->id} -> {$course->code}");
        return back()->with('ok', __('បានដកនិស្សិតចេញពីថ្នាក់'));
    }

    public function destroy(Course $course)
    {
        AuditLog::record('course_deleted', $course->code);
        $course->delete();
        return redirect('/courses')->with('ok', __('បានលុបមុខវិជ្ជា'));
    }

    public static function authorizeCourse(Course $c): void
    {
        $u = auth()->user();
        abort_unless(
            $u->isAdmin()
            || $u->isDean()
            || $u->isViceDean()
            || $c->lecturer_id === $u->id,
            403
        );
    }
}
