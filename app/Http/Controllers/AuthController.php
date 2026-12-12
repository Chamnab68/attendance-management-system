<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function show() { return view('auth.login'); }

    public function login(Request $r)
    {
        $cred = $r->validate(['email' => 'required|email', 'password' => 'required']);

        if (Auth::attempt($cred, $r->boolean('remember'))) {
            $r->session()->regenerate();
            AuditLog::record('login');
            $destination = auth()->user()->isStudent() ? '/app' : '/dashboard';
            return redirect()->intended($destination);
        }

        AuditLog::record('login_failed', $r->email);
        return back()->withErrors(['email' => __('អ៊ីមែល ឬពាក្យសម្ងាត់មិនត្រឹមត្រូវ')])->onlyInput('email');
    }

    public function logout(Request $r)
    {
        AuditLog::record('logout');
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();
        return redirect('/login');
    }
}
