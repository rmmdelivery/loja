<?php

namespace App\Support\Tenancy;

final class TenantContext
{
    public function __construct(
        private readonly int $organizationId,
        private readonly int $unitId,
        private readonly ?int $userId = null
    ) {
    }

    public function organizationId(): int
    {
        return $this->organizationId;
    }

    public function unitId(): int
    {
        return $this->unitId;
    }

    public function userId(): ?int
    {
        return $this->userId;
    }

    public function isResolved(): bool
    {
        return $this->organizationId > 0 && $this->unitId > 0;
    }
}
