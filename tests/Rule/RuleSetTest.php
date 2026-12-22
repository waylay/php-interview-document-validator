<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rule;

use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;
use DocumentValidation\Rule\MaxDocumentSizeRule;
use DocumentValidation\Rule\RequiredMetadataFieldsRule;
use DocumentValidation\Rule\RuleSet;
use PHPUnit\Framework\TestCase;

final class RuleSetTest extends TestCase
{
    public function testPassesWhenAllRulesPass(): void
    {
        $ruleSet = new RuleSet([
            new MaxDocumentSizeRule(50),
            new RequiredMetadataFieldsRule(['author']),
        ]);

        $document = new Document('1', 't', 'hello', ['author' => 'Alice']);

        self::assertTrue($ruleSet->validate($document)->isValid());
    }

    public function testCollectsErrorsFromAllFailingRulesAndSupportsNesting(): void
    {
        $inner = new RuleSet([
            new MaxDocumentSizeRule(2),
            new RequiredMetadataFieldsRule(['author']),
        ]);
        $outer = new RuleSet([
            $inner,
            new RequiredMetadataFieldsRule(['category']),
        ]);

        $result = $outer->validate(new Document('1', 't', 'too long'));

        self::assertFalse($result->isValid());
        self::assertCount(3, $result->getErrors());
        self::assertSame("Missing required metadata field 'author'.", $result->getErrors()[1]);
        self::assertSame("Missing required metadata field 'category'.", $result->getErrors()[2]);
    }

    public function testStopOnFirstFailureShortCircuits(): void
    {
        $secondExecuted = false;
        $first = new class implements ValidationRuleInterface {
            public function validate(Document $document): ValidationResult
            {
                return ValidationResult::invalid(['First failure']);
            }
        };
        $second = new class ($secondExecuted) implements ValidationRuleInterface {
            public function __construct(private bool &$flag)
            {
            }

            public function validate(Document $document): ValidationResult
            {
                $this->flag = true;

                return ValidationResult::invalid(['Second failure']);
            }
        };

        $ruleSet = new RuleSet([$first, $second], stopOnFirstFailure: true);
        $result = $ruleSet->validate(new Document('1', 't', 'content'));

        self::assertFalse($result->isValid());
        self::assertSame(['First failure'], $result->getErrors());
        self::assertFalse($secondExecuted);
    }

    public function testGetRulesReturnsNormalizedListInOrder(): void
    {
        $sizeRule = new MaxDocumentSizeRule(50);
        $metadataRule = new RequiredMetadataFieldsRule(['author']);

        $ruleSet = new RuleSet(['size' => $sizeRule, 'meta' => $metadataRule]);

        self::assertSame([$sizeRule, $metadataRule], $ruleSet->getRules());
    }

    public function testRejectsEmptyRules(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RuleSet([]);
    }

    public function testRejectsNonRuleEntries(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RuleSet(['not-a-rule']);
    }
}
