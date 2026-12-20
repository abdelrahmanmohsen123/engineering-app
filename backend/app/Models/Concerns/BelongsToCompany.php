<?php

namespace App\Models\Concerns;

use App\Models\Company;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToCompany
{
    public static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company_tenant', function (Builder $builder) {
            /** @var TenantContext $ctx */
            $ctx = app(TenantContext::class);
            $companyId = $ctx->getCompanyId();

            if ($companyId !== null) {
                $builder->where($builder->getModel()->getTable() . '.company_id', $companyId);
            }
        });

        static::creating(function (Model $model) {
            /** @var TenantContext $ctx */
            $ctx = app(TenantContext::class);
            $companyId = $ctx->getCompanyId();

            if ($companyId !== null) {
                // Always enforce active tenant company_id on creation
                $model->setAttribute('company_id', $companyId);
            }
        });
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
