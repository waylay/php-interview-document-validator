<?php

declare(strict_types=1);

namespace DocumentValidation\Contract;

use DocumentValidation\Exception\UnknownTenantException;

interface TenantRuleProviderInterface
{
    /**
     * @return list<ValidationRuleInterface>
     *
     * @throws UnknownTenantException
     */
    public function getRulesForTenant(string $tenantId): array;
}
