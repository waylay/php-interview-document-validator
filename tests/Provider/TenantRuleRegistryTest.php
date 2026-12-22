<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Provider;

use DocumentValidation\Exception\UnknownTenantException;
use DocumentValidation\Provider\TenantRuleRegistry;
use DocumentValidation\Rule\MaxDocumentSizeRule;
use DocumentValidation\Rule\RequiredMetadataFieldsRule;
use PHPUnit\Framework\TestCase;

final class TenantRuleRegistryTest extends TestCase
{
    public function testConstructorRegisterAndAddRule(): void
    {
        $sizeRule = new MaxDocumentSizeRule(100);
        $metadataRule = new RequiredMetadataFieldsRule(['author']);

        $registry = new TenantRuleRegistry([
            'tenant-a' => [$sizeRule],
        ]);
        $registry->addRule('tenant-a', $metadataRule);
        $registry->register('tenant-b');

        self::assertTrue($registry->hasTenant('tenant-a'));
        self::assertTrue($registry->hasTenant('tenant-b'));
        self::assertFalse($registry->hasTenant('tenant-c'));

        self::assertSame([$sizeRule, $metadataRule], $registry->getRulesForTenant('tenant-a'));
        self::assertSame([], $registry->getRulesForTenant('tenant-b'));
    }

    public function testThrowsUnknownTenantExceptionForUnregisteredTenant(): void
    {
        $registry = new TenantRuleRegistry();

        $this->expectException(UnknownTenantException::class);
        $this->expectExceptionMessage("No validation configuration registered for tenant 'unknown'.");

        $registry->getRulesForTenant('unknown');
    }

    public function testRejectsEmptyTenantIdOnRegister(): void
    {
        $registry = new TenantRuleRegistry();

        $this->expectException(\InvalidArgumentException::class);
        $registry->register('   ');
    }

    public function testRejectsEmptyTenantIdOnAddRule(): void
    {
        $registry = new TenantRuleRegistry();

        $this->expectException(\InvalidArgumentException::class);
        $registry->addRule('', new MaxDocumentSizeRule(10));
    }

    public function testRejectsMalformedConstructorEntries(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new TenantRuleRegistry([
            'tenant-a' => ['not-a-rule'],
        ]);
    }
}
