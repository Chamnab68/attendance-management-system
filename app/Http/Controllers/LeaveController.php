<?php

namespace App\Http\Controllers;

use App\Models\{Attendance, AttendanceSession, AuditLog, LeaveRequest};
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        $q = LeaveRequest::with('user', 'course')->latest();
        if ($u->isLecturer()) {
            $q->where(function ($query) use ($u) {
                $query->where('user_id', $u->id)
                    ->orWhereIn('course_id', $u->taught()->pluck('id'));
            });
        } elseif ($u->isDean() || $u->isViceDean()) {
            $q->where('status', 'pending');
        } elseif ($u->isAdmin()) {
            // Admin reviews escalated requests and regular requests.
        } else {
            $q->where('user_id', $u->id);
        }
        $leaves = $q->get();
        if ($u->isDean() || $u->isViceDean()) {
            $leaves = $leaves->filter(fn (LeaveRequest $leave) =>
                (int) $leave->date_from->diffInDays($leave->date_to) + 1 <= 2
            )->values();
        }
        $courses = $u->isStudent() ? $u->enrolled()->get() : collect();
        return view('leaves.index', compact('leaves', 'courses'));
    }

    public function store(Request $r)
    {
        $u = auth()->user();
        $d = $r->validate([
            'course_id' => ($u->isStudent() ? 'required' : 'nullable').'|exists:courses,id',
            'date_from' => 'required|date', 'date_to' => 'required|date|after_or_equal:date_from',
            'reason' => 'required|string|max:500',
        ]);
        $duration = (int) now()->parse($d['date_from'])->diffInDays(now()->parse($d['date_to'])) + 1;
        $status = $duration > 2 ? 'pending_admin' : 'pending';
        LeaveRequest::create($d + [
            'user_id' => $u->id,
            'status' => $status,
        ]);
        if ($status === 'pending_admin') {
            AuditLog::record('leave_escalated', "{$d['date_from']} → {$d['date_to']} ({$duration} days)");
        }
        AuditLog::record('leave_requested', "{$d['date_from']} → {$d['date_to']}");
        return back()->with('ok', __('បានផ្ញើសំណើច្បាប់ សូមរង់ចាំការអនុម័ត'));
    }

    public function review(Request $r, LeaveRequest $leave)
    {
        $u = auth()->user();
        $duration = (int) $leave->date_from->diffInDays($leave->date_to) + 1;
        $isDeanReviewer = ($u->isDean() || $u->isViceDean()) && $duration <= 2 && $leave->status === 'pending';
        $isAdminReviewer = $u->isAdmin() && in_array($leave->status, ['pending', 'pending_admin'], true);
        $isLecturerReviewer = $u->isLecturer() && $leave->course && $leave->course->lecturer_id === $u->id
            && $duration <= 2 && $leave->status === 'pending';
        abort_unless($isAdminReviewer || $isDeanReviewer || $isLecturerReviewer, 403);
        $r->validate(['decision' => 'required|in:approved,rejected']);
        $leave->update(['status' => $r->decision, 'reviewed_by' => $u->id]);

        if ($r->decision === 'approved' && $leave->course_id) {
            $ids = AttendanceSession::where('course_id', $leave->course_id)
                ->whereDate('starts_at', '>=', $leave->date_from)->whereDate('starts_at', '<=', $leave->date_to)->pluck('id');
            Attendance::whereIn('session_id', $ids)->where('user_id', $leave->user_id)->where('status', 'absent')
                ->update(['status' => 'permission', 'method' => 'manual', 'note' => 'ច្បាប់ត្រូវបានអនុម័ត']);
        }
        AuditLog::record('leave_'.$r->decision, "leave #{$leave->id}");
        return back()->with('ok', __('បានរក្សាទុកការសម្រេច'));
    }
}
