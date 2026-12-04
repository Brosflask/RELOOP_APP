<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The shared audit log, read-only, newest first. */
class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:100'],
            'user' => ['nullable', 'integer', 'min:1'],
        ]);

        $action = trim($filters['action'] ?? '');

        return Inertia::render('Admin/AuditLogs/Index', [
            'logs' => AuditLog::query()
                ->with('user:id,name')
                ->when($action !== '', fn ($query) => $query->where('action', 'like', $action.'%'))
                ->when($filters['user'] ?? null, fn ($query, $id) => $query->where('user_id', $id))
                ->latest('id')
                ->paginate(50)
                ->withQueryString()
                ->through(fn (AuditLog $log) => self::present($log)),
            'filters' => ['action' => $action, 'user' => $filters['user'] ?? null],
            'actionGroups' => AuditLog::query()
                ->selectRaw("DISTINCT action")
                ->orderBy('action')
                ->limit(200)
                ->pluck('action')
                ->map(fn ($loggedAction) => explode('.', $loggedAction)[0])
                ->unique()
                ->values(),
        ]);
    }

    /** Shape of one entry for the admin pages. */
    public static function present(AuditLog $log): array
    {
        $type = $log->subject_type;
        $model = $type ? (Relation::getMorphedModel($type) ?? $type) : null;

        return [
            'id' => $log->id,
            'action' => $log->action,
            'by' => $log->user?->only('id', 'name'),
            'subject' => $type ? ['type' => class_basename($model), 'id' => $log->subject_id] : null,
            'metadata' => $log->metadata ?? [],
            'ip_address' => $log->ip_address,
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }
}
