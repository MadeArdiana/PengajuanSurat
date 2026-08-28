<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\Concerns\Paginates;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    use Paginates;

    public function index(Request $request): JsonResponse
    {
        $query = AuditLog::query()->with('user');

        $search = trim((string) $request->input('search'));
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like) {
                $q->where('audit_logs.action', 'like', $like)
                    ->orWhereHas('user', function ($u) use ($like) {
                        $u->where('users.name', 'like', $like)
                            ->orWhere('users.username', 'like', $like)
                            ->orWhere('users.email', 'like', $like);
                    });
            });
        }

        if ($action = $request->input('action')) {
            $query->where('audit_logs.action', $action);
        }

        if ($from = $request->input('date_from')) {
            $query->whereDate('audit_logs.created_at', '>=', $from);
        }

        if ($to = $request->input('date_to')) {
            $query->whereDate('audit_logs.created_at', '<=', $to);
        }

        $logs = $query->latest('audit_logs.created_at')
            ->paginate($this->perPage($request, default: 15));

        return response()->json([
            'logs' => collect($logs->items())
                ->map(fn (AuditLog $log) => $this->serialize($log))
                ->values(),
            'meta' => $this->paginationMeta($logs),
            'actions' => AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action')->values(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serialize(AuditLog $log): array
    {
        $user = $log->user;

        return [
            'id' => $log->id,
            'action' => $log->action,
            'user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'role' => $user->role,
            ] : null,
            'subject_type' => $log->subject_type,
            'subject_id' => $log->subject_id,
            'meta' => $log->meta,
            'ip' => $log->ip,
            'created_at' => $log->created_at?->toISOString(),
        ];
    }
}
