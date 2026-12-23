<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::query()
            ->when($request->user_id, fn ($q, $id) => $q->where('user_id', $id))
            ->when($request->type, fn ($q, $t) => $q->where('subject_type', $t))
            ->when($request->action, fn ($q, $a) => $q->where('action', $a))
            ->latest('id')->paginate(30)->withQueryString();

        return view('audit.index', [
            'logs' => $logs,
            'users' => User::whereIn('role', array_keys(User::STAFF_ROLES))->orderBy('name')->get(['id', 'name']),
            'types' => AuditLog::distinct()->orderBy('subject_type')->pluck('subject_type'),
        ]);
    }
}
