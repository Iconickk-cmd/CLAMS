<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use LogicException;

trait BelongsToCompany
{
    protected static function bootBelongsToCompany(): void
    {
        static::addGlobalScope('company_tenant', function (Builder $query) {
            $companyId = app(TenantContext::class)->companyId();

            if ($companyId === null) {
                $query->whereRaw('1 = 0');
                return;
            }

            $query->where(
                $query->getModel()->qualifyColumn('company_id'),
                $companyId
            );
        });

        static::creating(function (Model $model) {
            $companyId = app(TenantContext::class)->companyId();

            if ($companyId === null) {
                throw new LogicException(
                    'Cannot create a company-owned record without a resolved company tenant.'
                );
            }

            if (
                $model->getAttribute('company_id') !== null
                && (int) $model->getAttribute('company_id') !== $companyId
            ) {
                throw new LogicException(
                    'Cannot create a record for another company.'
                );
            }

            $model->setAttribute('company_id', $companyId);
        });

        static::updating(function (Model $model) {
            $model->assertCurrentCompanyOwnership();
        });

        static::deleting(function (Model $model) {
            $model->assertCurrentCompanyOwnership();
        });

        static::forceDeleting(function (Model $model) {
            $model->assertCurrentCompanyOwnership();
        });

        static::restoring(function (Model $model) {
            $model->assertCurrentCompanyOwnership();
        });
    }

    protected function assertCurrentCompanyOwnership(): void
    {
        $companyId = app(TenantContext::class)->companyId();
        $originalCompanyId = $this->getRawOriginal('company_id');

        if (
            $companyId === null
            || $originalCompanyId === null
            || (int) $originalCompanyId !== $companyId
            || (int) $this->getAttribute('company_id') !== $companyId
        ) {
            throw new LogicException(
                'This operation is not permitted outside the resolved company tenant.'
            );
        }
    }
}