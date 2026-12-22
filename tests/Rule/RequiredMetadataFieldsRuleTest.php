<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rule;

use DocumentValidation\Model\Document;
use DocumentValidation\Rule\RequiredMetadataFieldsRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RequiredMetadataFieldsRuleTest extends TestCase
{
    public function testPassesWhenAllRequiredFieldsArePresent(): void
    {
        $rule = new RequiredMetadataFieldsRule(['author', 'version', 'priority', 'published', 'tags']);
        $document = new Document('1', 't', 'body', [
            'author' => 'Alice',
            'version' => 0,
            'priority' => 0.0,
            'published' => false,
            'tags' => ['finance'],
        ]);

        self::assertTrue($rule->validate($document)->isValid());
    }

    public function testCollectsAllMissingAndInvalidFieldErrors(): void
    {
        $rule = new RequiredMetadataFieldsRule(['author', 'reviewer', 'title', 'tags', 'author']);
        $document = new Document('1', 't', 'body', [
            'reviewer' => null,
            'title' => '   ',
            'tags' => [],
        ]);

        $result = $rule->validate($document);

        self::assertFalse($result->isValid());
        self::assertSame([
            "Missing required metadata field 'author'.",
            "Required metadata field 'reviewer' cannot be null.",
            "Required metadata field 'title' cannot be empty.",
            "Required metadata field 'tags' cannot be empty.",
        ], $result->getErrors());
    }

    public function testAllowEmptyStringsOption(): void
    {
        $rule = new RequiredMetadataFieldsRule(['notes'], allowEmptyStrings: true);
        $document = new Document('1', 't', 'body', ['notes' => '   ']);

        self::assertTrue($rule->validate($document)->isValid());
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function invalidConfigProvider(): iterable
    {
        yield 'empty list' => [[]];
        yield 'blank field name' => [['  ']];
        yield 'non-string field name' => [[42]];
    }

    /**
     * @param array<mixed> $fields
     */
    #[DataProvider('invalidConfigProvider')]
    public function testRejectsInvalidConfiguration(array $fields): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new RequiredMetadataFieldsRule($fields);
    }
}
