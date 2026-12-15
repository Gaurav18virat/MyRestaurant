<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\LoginActivity;
use Illuminate\Http\Request;

class LogController extends Controller
{
    public function audit(Request $request)
    {
        return view('admin.logs.audit', [
            'logs' => AuditLog::with('user', 'restaurant')
                ->when($request->action, fn ($q, $a) => $q->where('action', 'like', $a.'%'))
                ->latest('created_at')->paginate(30)->withQueryString(),
        ]);
    }

    public function logins(Request $request)
    {
        return view('admin.logs.logins', [
            'logs' => LoginActivity::with('user')
                ->when($request->event, fn ($q, $e) => $q->where('event', $e))
                ->when($request->q, fn ($q, $s) => $q->where('email', 'like', "%$s%"))
                ->latest('created_at')->paginate(30)->withQueryString(),
        ]);
    }
}
