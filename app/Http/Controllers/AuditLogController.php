<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $r)
    {
        $logs = AuditLog::with('user')
            ->when($r->event, fn ($q, $v) => $q->where('event', $v))
            ->when($r->user_id, fn ($q, $v) => $q->where('user_id', $v))
            ->when($r->type, fn ($q, $v) => $q->where('auditable_type', $v))
            ->latest('id')->paginate(50)->withQueryString();

        return view('audit.index', compact('logs'));
    }
}
