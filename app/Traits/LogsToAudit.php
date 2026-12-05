<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait LogsToAudit
{
    protected function logAudit(string $action, Model $model, array $changes = [], array $old = []): void
    {
        $user = Auth::user();
        $orgId = $user?->organisation_id ?? $model->getAttribute('organisation_id');
        if (!$orgId) {
            return;
        }

        AuditLog::create([
            'organisation_id' => $orgId,
            'user_id'         => $user?->id,
            'model_type'      => class_basename($model),
            'model_id'        => $model->getKey(),
            'action'          => $action,
            'old_values'      => $old ?: null,
            'new_values'      => $changes ?: null,
            'ip_address'      => request()?->ip(),
            'user_agent'      => substr((string) request()?->userAgent(), 0, 255),
        ]);
    }
}
