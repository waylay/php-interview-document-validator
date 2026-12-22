<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rule;

use DocumentValidation\Model\Document;
use DocumentValidation\Rule\AllowedMetadataValuesRule;
use PHPUnit\Framework\TestCase;

final class AllowedMetadataValuesRuleTest extends TestCase
{
    public function testPassesForAllowedValue(): void
    {
        $rule = new AllowedMetadataValuesRule('format', ['pdf', 'docx', 'pdf']);
        $document = new Document('1', 't', 'body', ['format' => 'pdf']);

        self::assertTrue($rule->validate($document)->isValid());
    }

    public function testPassesWhenFieldIsMissingOrNull(): void
    {
        $rule = new AllowedMetadataValuesRule('format', ['pdf', 'docx']);

        self::assertTrue($rule->validate(new Document('1', 't', 'body'))->isValid());
        self::assertTrue($rule->validate(new Document('2', 't', 'body', ['format' => null]))->isValid());
    }

    public function testFailsForDisallowedValueWithStrictComparison(): void
    {
        $stringRule = new AllowedMetadataValuesRule('format', ['pdf', 'docx']);
        $result = $stringRule->validate(new Document('1', 't', 'body', ['format' => 0]));

        self::assertFalse($result->isValid());
        self::assertSame(
            ["Metadata field 'format' has invalid value 0. Allowed values: 'pdf', 'docx'."],
            $result->getErrors(),
        );

        $intRule = new AllowedMetadataValuesRule('version', [1, 2]);
        $strictResult = $intRule->validate(new Document('2', 't', 'body', ['version' => '1']));

        self::assertFalse($strictResult->isValid());
        self::assertSame(
            ["Metadata field 'version' has invalid value '1'. Allowed values: 1, 2."],
            $strictResult->getErrors(),
        );
    }

    public function testFormatsNonScalarAndBooleanValuesSafely(): void
    {
        $rule = new AllowedMetadataValuesRule('flags', [true, false]);
        $result = $rule->validate(new Document('1', 't', 'body', ['flags' => ['nested' => true]]));

        self::assertFalse($result->isValid());
        self::assertSame(
            ['Metadata field \'flags\' has invalid value {"nested":true}. Allowed values: true, false.'],
            $result->getErrors(),
        );
    }

    public function testRejectsEmptyFieldName(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AllowedMetadataValuesRule('   ', ['pdf']);
    }

    public function testRejectsEmptyAllowedValuesList(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new AllowedMetadataValuesRule('format', []);
    }
}
