<?php

namespace App\Http\Controllers\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait RecordsAudit
{
    /**
     * Catat aksi yang dilakukan oleh user yang sedang login.
     */
    protected function audit(string $action, ?Model $subject = null, array $meta = []): void
    {
        AuditLog::record(Auth::user(), $action, $subject, $meta);
    }
}
