<?php

namespace App\Http\Controllers;

use App\Models\{AuditLog, User};
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function nextCode(string $role)
    {
        abort_unless(array_key_exists($role, User::ROLES), 422);
        return response()->json(['code' => User::nextCodeForRole($role)]);
    }

    public function index(Request $r)
    {
        $role = $r->query('role');
        $search = $r->query('q');
        $search = is_string($search) ? trim($search) : '';
        $users = null;

        if (is_string($role) && array_key_exists($role, User::ROLES)) {
            $users = User::where('role', $role)
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                    ->where('name', 'like', "%$search%")
                    ->orWhere('email', 'like', "%$search%")
                    ->orWhere('code', 'like', "%$search%")))
                ->orderBy('name')
                ->simplePaginate(20)
                ->withQueryString();
        }

        return view('admin.users', compact('users'));
    }

    public function store(Request $r)
    {
        $d = $r->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|unique:users',
            'role' => 'required|in:admin,dean,vice_dean,lecturer,student,staff',
            'department' => 'nullable|string|max:120',
            'faculty' => 'nullable|string|max:150',
            'major' => 'nullable|string|max:180',
            'password' => 'required|string|min:8',
        ]);
        $faculty = $d['faculty'] ?? null;
        $major = $d['major'] ?? null;
        if ($faculty) {
            abort_unless(in_array($faculty, User::FACULTIES, true), 422, __('មហាវិទ្យាល័យមិនត្រឹមត្រូវ'));
            if ($major) {
                abort_unless(in_array($major, User::MAJOR_GROUPS[$faculty] ?? [], true), 422, __('ជំនាញមិនស្ថិតនៅក្នុងមហាវិទ្យាល័យដែលបានជ្រើស'));
            }
        }
        $d['code'] = User::nextCodeForRole($d['role']);
        $u = User::create($d);
        AuditLog::record('user_created', "{$u->email} ({$u->role})");
        return back()->with('ok', __('បានបង្កើតគណនី :name', ['name' => $u->name]));
    }

    public function resetDevice(User $user)
    {
        $user->update(['device_hash' => null]);
        AuditLog::record('device_reset', $user->email);
        return back()->with('ok', __('បានកំណត់ឧបករណ៍ឡើងវិញសម្រាប់ :name', ['name' => $user->name]));
    }

    public function destroy(User $user)
    {
        abort_if($user->id === auth()->id(), 422, __('មិនអាចលុបគណនីខ្លួនឯងបានទេ'));
        AuditLog::record('user_deleted', $user->email);
        $user->delete();
        return back()->with('ok', __('បានលុបគណនី'));
    }
}
