<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $r)
    {
        $logs = AuditLog::with('user')
            ->when($r->suspect, fn ($q) => $q->where('action', 'like', 'proxy_suspect%'))
            ->latest()->paginate(25)->withQueryString();
        return view('admin.audit', compact('logs'));
    }
}
