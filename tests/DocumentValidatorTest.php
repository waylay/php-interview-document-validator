<?php

declare(strict_types=1);

namespace DocumentValidation\Tests;

use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\DocumentValidator;
use DocumentValidation\Exception\UnknownTenantException;
use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;
use DocumentValidation\Provider\TenantRuleRegistry;
use DocumentValidation\Rule\MaxDocumentSizeRule;
use DocumentValidation\Rule\ProhibitedWordsRule;
use DocumentValidation\Rule\RequiredMetadataFieldsRule;
use PHPUnit\Framework\TestCase;

final class DocumentValidatorTest extends TestCase
{
    public function testValidatesPassingAndMultiRuleFailingDocuments(): void
    {
        $registry = new TenantRuleRegistry([
            'tenant-a' => [
                new MaxDocumentSizeRule(20),
                new RequiredMetadataFieldsRule(['author']),
                new ProhibitedWordsRule(['secret']),
            ],
        ]);
        $validator = new DocumentValidator($registry);

        $validDoc = new Document('doc-1', 'tenant-a', 'Short clean doc.', ['author' => 'Alice']);
        self::assertTrue($validator->validate($validDoc)->isValid());

        $invalidDoc = new Document('doc-2', 'tenant-a', 'This is a very long secret document.');
        $result = $validator->validate($invalidDoc);

        self::assertFalse($result->isValid());
        self::assertCount(3, $result->getErrors());
    }

    public function testEnforcesTenantIsolation(): void
    {
        $registry = new TenantRuleRegistry([
            'strict' => [new ProhibitedWordsRule(['draft'])],
            'lenient' => [],
        ]);
        $validator = new DocumentValidator($registry);

        self::assertFalse($validator->validate(new Document('1', 'strict', 'Internal draft'))->isValid());
        self::assertTrue($validator->validate(new Document('2', 'lenient', 'Internal draft'))->isValid());
    }

    public function testPropagatesUnknownTenantException(): void
    {
        $validator = new DocumentValidator(new TenantRuleRegistry());

        $this->expectException(UnknownTenantException::class);

        $validator->validate(new Document('1', 'unregistered', 'body'));
    }

    public function testStopOnFirstFailureShortCircuitsRuleExecution(): void
    {
        $secondExecuted = false;
        $registry = new TenantRuleRegistry([
            'tenant-a' => [
                new MaxDocumentSizeRule(1),
                new class ($secondExecuted) implements ValidationRuleInterface {
                    public function __construct(private bool &$flag)
                    {
                    }

                    public function validate(Document $document): ValidationResult
                    {
                        $this->flag = true;

                        return ValidationResult::invalid(['Should not run']);
                    }
                },
            ],
        ]);

        $validator = new DocumentValidator($registry, stopOnFirstFailure: true);
        $result = $validator->validate(new Document('1', 'tenant-a', 'too long'));

        self::assertFalse($result->isValid());
        self::assertCount(1, $result->getErrors());
        self::assertFalse($secondExecuted);
    }

    public function testSupportsCustomRules(): void
    {
        $prefixRule = new class ('DOC-') implements ValidationRuleInterface {
            public function __construct(private readonly string $prefix)
            {
            }

            public function validate(Document $document): ValidationResult
            {
                if (!str_starts_with($document->id, $this->prefix)) {
                    return ValidationResult::invalid(["Document ID must start with '{$this->prefix}'."]);
                }

                return ValidationResult::valid();
            }
        };

        $registry = new TenantRuleRegistry(['tenant-custom' => [$prefixRule]]);
        $validator = new DocumentValidator($registry);

        self::assertTrue($validator->validate(new Document('DOC-1', 'tenant-custom', ''))->isValid());
        self::assertSame(
            ["Document ID must start with 'DOC-'."],
            $validator->validate(new Document('INV-1', 'tenant-custom', ''))->getErrors(),
        );
        self::assertSame(
            ["Document ID must start with 'DOC-'."],
            $validator->validateWithRules(new Document('INV-2', 'any', ''), $prefixRule)->getErrors(),
        );
    }
}
