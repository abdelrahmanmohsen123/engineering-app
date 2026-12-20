<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;

class AuditLogService
{
    public function log(string $action, ?Model $model = null, ?array $oldValues = null, ?array $newValues = null): AuditLog
    {
        $user = auth()->user();
        $companyId = app(TenantContext::class)->getCompanyId() ?? $user?->company_id;

        return AuditLog::create([
            'company_id' => $companyId,
            'user_id' => $user?->id,
            'action' => $action,
            'auditable_type' => $model ? $model::class : null,
            'auditable_id' => $model?->getKey(),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => request()?->ip(),
        ]);
    }
}
