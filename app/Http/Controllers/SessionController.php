<?php

namespace App\Http\Controllers;

use App\Models\{Attendance, AttendanceSession, AuditLog, Course, LeaveRequest};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    public function store(Request $r, Course $course)
    {
        CourseController::authorizeCourse($course);
        $d = $r->validate([
            'week_number' => 'required|integer|between:1,'.max(15, (int) $course->total_weeks),
            'late_after' => 'required|integer|min:0|max:120',
            'lat' => 'nullable|numeric|between:-90,90',
            'lng' => 'nullable|numeric|between:-180,180',
            'radius' => 'nullable|integer|min:20|max:5000',
        ]);
        abort_unless($d['week_number'] <= $course->total_weeks, 422);
        if ($course->sessions()->where('is_open', true)->exists()) {
            return back()->withErrors(['week_number' => __('មានវគ្គកំពុងបើកហើយ សូមបិទវគ្គនោះសិន')]);
        }

        $weekNumber = (int) $d['week_number'];
        $startsAt = now();
        $duration = 90;
        if ($course->start_time && $course->end_time) {
            $startTime = now()->copy()->setTimeFromTimeString($course->start_time);
            $endTime = now()->copy()->setTimeFromTimeString($course->end_time);
            $duration = max(10, (int) $startTime->diffInMinutes($endTime));
        }
        $endsAt = $startsAt->copy()->addMinutes($duration);

        $existing = $course->sessions()->where('week_number', $weekNumber)->first();
        if ($existing) {
            $existing->update([
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'late_after' => $d['late_after'],
                'lat' => $d['lat'] ?? null,
                'lng' => $d['lng'] ?? null,
                'radius' => $d['radius'] ?? null,
                'is_open' => true,
            ]);
            $s = $existing;
        } else {
            $s = $course->sessions()->create([
            'title' => __('សប្តាហ៍ទី :week', ['week' => $weekNumber]),
            'week_number' => $weekNumber,
            'starts_at' => $startsAt,
            'ends_at' => $endsAt,
            'late_after' => $d['late_after'], 'lat' => $d['lat'] ?? null, 'lng' => $d['lng'] ?? null,
            'radius' => $d['radius'] ?? null, 'is_open' => true,
            ]);
        }
        AuditLog::record('session_opened', "{$course->code} #{$s->id}");
        return redirect("/sessions/{$s->id}");
    }

    public function show(AttendanceSession $session)
    {
        $this->expireIfEnded($session);
        $session->load('course.students');
        CourseController::authorizeCourse($session->course);
        $records = $session->attendances()->get()->keyBy('user_id');
        return view('sessions.show', compact('session', 'records'));
    }

    /** Polled by the lecturer screen: returns the current rotating code + live roll-call. */
    public function feed(AttendanceSession $session)
    {
        CourseController::authorizeCourse($session->course);
        $this->expireIfEnded($session);
        $rows = $session->attendances()->with('user:id,name,code')->latest('updated_at')->get()
            ->map(fn ($a) => ['id' => $a->user_id, 'name' => $a->user->name, 'code' => $a->user->code, 'status' => $a->status, 'label' => $a->label(), 'time' => optional($a->checked_at)->format('H:i:s')]);
        return response()->json([
            'open' => $session->is_open && $session->ends_at->isFuture(),
            'code' => $session->currentCode(),
            'left' => $session->secondsLeft(),
            'step' => AttendanceSession::step(),
            'url' => url('/scan?s='.$session->id.'&c='.$session->currentCode()),
            'rows' => $rows,
        ]);
    }

    public function mark(Request $r, AttendanceSession $session)
    {
        CourseController::authorizeCourse($session->course);
        $d = $r->validate(['user_id' => 'required|exists:users,id', 'status' => 'required|in:present,late,permission,absent', 'note' => 'nullable|string|max:200']);
        abort_unless($session->course->students()->where('users.id', $d['user_id'])->exists(), 422);

        $old = Attendance::where(['session_id' => $session->id, 'user_id' => $d['user_id']])->value('status');
        Attendance::updateOrCreate(
            ['session_id' => $session->id, 'user_id' => $d['user_id']],
            ['status' => $d['status'], 'method' => 'manual', 'note' => $d['note'] ?? null, 'checked_at' => now(), 'ip' => $r->ip()]
        );
        AuditLog::record('attendance_edited', "session {$session->id} user {$d['user_id']}: ".($old ?? '-')." -> {$d['status']}");
        return back();
    }

    public function markAllPresent(Request $r, AttendanceSession $session)
    {
        CourseController::authorizeCourse($session->course);

        $now = now();
        $markedCount = DB::transaction(function () use ($session, $r, $now) {
            $markedCount = 0;
            $session->course->students()->select('users.id')->chunkById(100, function ($students) use ($session, $r, $now, &$markedCount) {
                $rows = $students->map(fn ($student) => [
                    'session_id' => $session->id,
                    'user_id' => $student->id,
                    'status' => 'present',
                    'method' => 'manual',
                    'note' => null,
                    'ip' => $r->ip(),
                    'checked_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                Attendance::upsert(
                    $rows,
                    ['session_id', 'user_id'],
                    ['status', 'method', 'note', 'ip', 'checked_at', 'updated_at']
                );
                $markedCount += \count($rows);
            }, 'users.id');

            if ($markedCount > 0) {
                AuditLog::record('attendance_bulk_marked', "session {$session->id}: {$markedCount} students marked present");
            }

            return $markedCount;
        });

        if ($markedCount === 0) {
            return back()->withErrors(['attendance' => __('ថ្នាក់នេះមិនទាន់មាននិស្សិត')]);
        }

        return back()->with('ok', __('បានកត់វត្តមានជូននិស្សិតទាំងអស់'));
    }

    public function close(AttendanceSession $session)
    {
        CourseController::authorizeCourse($session->course);
        $this->closeSession($session);
        return redirect("/courses/{$session->course_id}")->with('ok', __('បានបិទវគ្គ និងកត់អវត្តមានស្វ័យប្រវត្តិ'));
    }

    private function expireIfEnded(AttendanceSession $session): void
    {
        if ($session->is_open && $session->ends_at->isPast()) {
            $this->closeSession($session);
        }
    }

    private function closeSession(AttendanceSession $session): void
    {
        if (!$session->is_open) return;
        $date = $session->starts_at->toDateString();

        foreach ($session->course->students as $st) {
            if ($session->attendances()->where('user_id', $st->id)->exists()) continue;
            $excused = LeaveRequest::where('user_id', $st->id)->where('status', 'approved')
                ->where(fn ($q) => $q->whereNull('course_id')->orWhere('course_id', $session->course_id))
                ->whereDate('date_from', '<=', $date)->whereDate('date_to', '>=', $date)->exists();
            Attendance::create([
                'session_id' => $session->id, 'user_id' => $st->id,
                'status' => $excused ? 'permission' : 'absent', 'method' => 'auto', 'checked_at' => now(),
            ]);
        }
        $session->update(['is_open' => false, 'ends_at' => now()]);
        AuditLog::record('session_closed', "#{$session->id}");
    }
}
