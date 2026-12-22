<?php

declare(strict_types=1);

namespace DocumentValidation\Provider;

use DocumentValidation\Contract\TenantRuleProviderInterface;
use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\Exception\UnknownTenantException;

final class TenantRuleRegistry implements TenantRuleProviderInterface
{
    /** @var array<string, list<ValidationRuleInterface>> */
    private array $tenantRules = [];

    /**
     * @param array<string, array<mixed>> $tenantRules
     */
    public function __construct(array $tenantRules = [])
    {
        foreach ($tenantRules as $tenantId => $rules) {
            if (!is_string($tenantId) || trim($tenantId) === '') {
                throw new \InvalidArgumentException('Tenant ID keys must be non-empty strings.');
            }

            if (!is_array($rules)) {
                throw new \InvalidArgumentException(
                    sprintf("Rules configured for tenant '%s' must be an array of ValidationRuleInterface instances.", $tenantId),
                );
            }

            $validatedRules = [];
            foreach ($rules as $rule) {
                if (!$rule instanceof ValidationRuleInterface) {
                    throw new \InvalidArgumentException(
                        sprintf("All rules configured for tenant '%s' must implement ValidationRuleInterface.", $tenantId),
                    );
                }
                $validatedRules[] = $rule;
            }

            $this->register($tenantId, ...$validatedRules);
        }
    }

    public function register(string $tenantId, ValidationRuleInterface ...$rules): void
    {
        $this->assertValidTenantId($tenantId);

        $this->tenantRules[$tenantId] = array_values($rules);
    }

    public function addRule(string $tenantId, ValidationRuleInterface $rule): void
    {
        $this->assertValidTenantId($tenantId);

        $this->tenantRules[$tenantId][] = $rule;
    }

    public function hasTenant(string $tenantId): bool
    {
        return array_key_exists($tenantId, $this->tenantRules);
    }

    /**
     * @return list<ValidationRuleInterface>
     *
     * @throws UnknownTenantException
     */
    public function getRulesForTenant(string $tenantId): array
    {
        if (!array_key_exists($tenantId, $this->tenantRules)) {
            throw UnknownTenantException::forTenant($tenantId);
        }

        return $this->tenantRules[$tenantId];
    }

    private function assertValidTenantId(string $tenantId): void
    {
        if (trim($tenantId) === '') {
            throw new \InvalidArgumentException('Tenant ID cannot be empty.');
        }
    }
}
