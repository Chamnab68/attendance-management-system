<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, StaffAttendance};
use Illuminate\Http\Request;

class StaffController extends Controller
{
    public function index()
    {
        $u = auth()->user();
        $today = StaffAttendance::where(['user_id' => $u->id, 'work_date' => today()])->first();
        $mine = StaffAttendance::where('user_id', $u->id)->latest('work_date')->limit(14)->get();
        $all = $u->isAdmin() ? StaffAttendance::with('user')->whereDate('work_date', today())->orderBy('check_in')->get() : collect();
        return view('staff.index', compact('today', 'mine', 'all'));
    }

    public function checkIn(Request $r)
    {
        $rec = StaffAttendance::firstOrCreate(['user_id' => auth()->id(), 'work_date' => today()], ['ip' => $r->ip()]);
        if ($rec->check_in) return back()->withErrors(['x' => __('អ្នកបានចូលធ្វើការរួចហើយថ្ងៃនេះ')]);
        $rec->update(['check_in' => now(), 'ip' => $r->ip()]);
        AuditLog::record('staff_in');
        return back()->with('ok', __('បានកត់ម៉ោងចូល :time', ['time' => now()->format('H:i')]));
    }

    public function checkOut()
    {
        $rec = StaffAttendance::where(['user_id' => auth()->id(), 'work_date' => today()])->first();
        if (!$rec || !$rec->check_in) return back()->withErrors(['x' => __('សូមកត់ម៉ោងចូលសិន')]);
        if ($rec->check_out) return back()->withErrors(['x' => __('អ្នកបានកត់ម៉ោងចេញរួចហើយ')]);
        $rec->update(['check_out' => now()]);
        AuditLog::record('staff_out');
        return back()->with('ok', __('បានកត់ម៉ោងចេញ :time', ['time' => now()->format('H:i')]));
    }
}
