<?php

declare(strict_types=1);

namespace DocumentValidation\Exception;

final class UnknownTenantException extends \RuntimeException
{
    public static function forTenant(string $tenantId): self
    {
        return new self(sprintf("No validation configuration registered for tenant '%s'.", $tenantId));
    }
}
