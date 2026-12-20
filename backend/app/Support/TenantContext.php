<?php

namespace App\Support;

final class TenantContext
{
    private ?int $companyId = null;
    private bool $bypass = false;

    public function setCompanyId(?int $companyId): void
    {
        $this->companyId = $companyId;
        $this->bypass = false;
    }

    public function getCompanyId(): ?int
    {
        return $this->bypass ? null : $this->companyId;
    }

    public function bypass(bool $state = true): void
    {
        $this->bypass = $state;
    }

    public function isBypassed(): bool
    {
        return $this->bypass;
    }

    public function reset(): void
    {
        $this->companyId = null;
        $this->bypass = false;
    }
}
