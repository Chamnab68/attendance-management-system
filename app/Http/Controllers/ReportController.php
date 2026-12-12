<?php

namespace App\Http\Controllers;

use App\Models\{Attendance, AttendanceSession, Course, User};
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function index(Request $r)
    {
        [$courses, $course, $rows, $total, $faculties, $majors] = $this->build($r);
        return view('reports.index', compact('courses', 'course', 'rows', 'total', 'faculties', 'majors'));
    }

    public function export(Request $r)
    {
        [, $course, $rows, $total] = $this->build($r);
        abort_unless($course, 404);

        return response()->streamDownload(function () use ($rows, $course, $total) {
            $o = fopen('php://output', 'w');
            fwrite($o, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows Khmer correctly
            fputcsv($o, ['Course', $course->code.' - '.$course->name, 'Sessions', $total]);
            fputcsv($o, ['ID', 'Name', 'Present', 'Late', 'Permission', 'Absent', 'Rate %']);
            foreach ($rows as $x) fputcsv($o, [$x['code'], $x['name'], $x['present'], $x['late'], $x['permission'], $x['absent'], $x['rate']]);
            fclose($o);
        }, 'attendance-'.$course->code.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }

    private function build(Request $r): array
    {
        $u = auth()->user();
        $faculty = trim((string) $r->query('faculty'));
        $major = trim((string) $r->query('major'));

        if ($u->isDean() || $u->isViceDean()) {
            $faculty = $u->faculty ?: $faculty;
        }

        $courses = Course::query()
            ->when($u->isLecturer(), fn ($q) => $q->where('lecturer_id', $u->id))
            ->when($faculty !== '', fn ($q) => $q->whereHas('students', fn ($student) =>
                $student->where('role', 'student')->where('faculty', $faculty)
                    ->when($major !== '', fn ($majorQuery) => $majorQuery->where('major', $major))
            ))
            ->orderBy('code')
            ->get();
        $course = $r->course_id ? $courses->firstWhere('id', (int) $r->course_id) : $courses->first();
        $faculties = $u->isDean() || $u->isViceDean()
            ? collect(array_filter([$u->faculty]))
            : collect(User::FACULTIES);
        $majors = $faculty !== '' ? collect(User::MAJOR_GROUPS[$faculty] ?? []) : collect();
        if (!$course) return [$courses, null, collect(), 0, $faculties, $majors];

        $sessions = AttendanceSession::where('course_id', $course->id)->where('is_open', false)
            ->when($r->from, fn ($q, $v) => $q->whereDate('starts_at', '>=', $v))
            ->when($r->to, fn ($q, $v) => $q->whereDate('starts_at', '<=', $v))->pluck('id');

        $att = Attendance::whereIn('session_id', $sessions)->get()->groupBy('user_id');
        $rows = $course->students
            ->when($faculty !== '', fn ($students) => $students->where('faculty', $faculty))
            ->when($major !== '', fn ($students) => $students->where('major', $major))
            ->map(function ($s) use ($att, $sessions) {
            $a = $att->get($s->id, collect());
            $c = fn ($st) => $a->where('status', $st)->count();
            $ok = $c('present') + $c('late') + $c('permission');
            return [
                'id' => $s->id, 'code' => $s->code, 'name' => $s->name,
                'present' => $c('present'), 'late' => $c('late'), 'permission' => $c('permission'),
                'absent' => $sessions->count() - $ok,
                'rate' => $sessions->count() ? (int) round($ok / $sessions->count() * 100) : 0,
            ];
        });
        return [$courses, $course, $rows, $sessions->count(), $faculties, $majors];
    }
}
