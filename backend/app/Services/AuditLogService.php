<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    /**
     * Catat perubahan data sensitif ke tabel audit_logs (UAT 13).
     *
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function record(
        string $action,
        Model|string $target,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $description = null,
        ?User $actor = null
    ): AuditLog {
        $resolvedActor = $actor;

        if ($resolvedActor === null) {
            $request = app()->bound('request') ? request() : null;
            $resolvedActor = $request?->user('sanctum') ?? $request?->user() ?? auth()->user();
        }

        $auditableType = is_string($target) ? $target : class_basename($target);
        $auditableId = $target instanceof Model ? (int) $target->getKey() : null;

        $actorRole = null;
        if ($resolvedActor instanceof User) {
            $actorRole = $resolvedActor->getRoleNames()->first();
        }

        $ipAddress = app()->bound('request') ? request()->ip() : null;

        return AuditLog::create([
            'user_id'        => $resolvedActor?->id,
            'actor_name'     => $resolvedActor?->name ?? 'System',
            'actor_role'     => $actorRole,
            'action'         => $action,
            'auditable_type' => $auditableType,
            'auditable_id'   => $auditableId,
            'old_values'     => $oldValues,
            'new_values'     => $newValues,
            'description'    => $description,
            'ip_address'     => $ipAddress,
        ]);
    }
}
