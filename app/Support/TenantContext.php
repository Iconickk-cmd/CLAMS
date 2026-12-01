<?php

namespace App\Support;

use App\Models\Company;
use LogicException;

class TenantContext
{
    private ?Company $company = null;

    public function setCompany(Company $company): void
    {
        $this->company = $company;
    }

    public function company(): ?Company
    {
        return $this->company;
    }

    public function companyId(): ?int
    {
        return $this->company?->id;
    }

    public function hasCompany(): bool
    {
        return $this->company !== null;
    }

    public function requireCompany(): Company
    {
        if ($this->company === null) {
            throw new LogicException(
                'No company tenant has been resolved for this request.'
            );
        }

        return $this->company;
    }

    public function clear(): void
    {
        $this->company = null;
    }
}