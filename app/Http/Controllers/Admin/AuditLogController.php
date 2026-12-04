<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless(config('audit.enabled'), 404);
        abort_unless($request->user()->isAdmin(), 403);

        $logs = AuditLog::query()->orderByDesc('id')->paginate(50);

        return view('admin.reports.audit', compact('logs'));
    }
}
