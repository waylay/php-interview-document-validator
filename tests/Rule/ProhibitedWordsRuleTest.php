<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rule;

use DocumentValidation\Model\Document;
use DocumentValidation\Rule\ProhibitedWordsRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProhibitedWordsRuleTest extends TestCase
{
    public function testPassesForCleanOrEmptyContent(): void
    {
        $rule = new ProhibitedWordsRule(['secret', 'classified']);

        self::assertTrue($rule->validate(new Document('1', 't', 'Public release notes.'))->isValid());
        self::assertTrue($rule->validate(new Document('2', 't', ''))->isValid());
    }

    public function testDetectsMultipleMatchesAndDeduplicatesConfigCaseInsensitively(): void
    {
        $rule = new ProhibitedWordsRule(['Secret', 'secret', 'forbidden']);
        $result = $rule->validate(new Document('1', 't', 'This is SECRET and FORBIDDEN.'));

        self::assertFalse($result->isValid());
        self::assertSame([
            "Document content contains prohibited word 'Secret'.",
            "Document content contains prohibited word 'forbidden'.",
        ], $result->getErrors());
    }

    public function testCaseSensitiveMode(): void
    {
        $rule = new ProhibitedWordsRule(['Secret'], caseSensitive: true);

        self::assertTrue($rule->validate(new Document('1', 't', 'this is secret'))->isValid());
        self::assertFalse($rule->validate(new Document('2', 't', 'this is Secret'))->isValid());
    }

    public function testWholeWordMatchingAvoidsSubstringFalsePositives(): void
    {
        $rule = new ProhibitedWordsRule(['secret']);

        self::assertTrue($rule->validate(new Document('1', 't', 'The secretary filed the report.'))->isValid());
        self::assertFalse($rule->validate(new Document('2', 't', "Top-secret!\nNext line."))->isValid());
    }

    public function testSubstringModeMatchesInsideWords(): void
    {
        $rule = new ProhibitedWordsRule(['secret'], wholeWordOnly: false);

        self::assertFalse($rule->validate(new Document('1', 't', 'The secretary filed the report.'))->isValid());
    }

    public function testSupportsPhrasesSpecialRegexCharsAndUnicodeWords(): void
    {
        $rule = new ProhibitedWordsRule(['do not share', 'C++', '[REDACTED]', 'geheimnisvoll', 'über']);

        self::assertFalse($rule->validate(new Document('1', 't', 'Please do not share this.'))->isValid());
        self::assertFalse($rule->validate(new Document('2', 't', 'Legacy C++ code.'))->isValid());
        self::assertFalse($rule->validate(new Document('3', 't', 'Value: [REDACTED]'))->isValid());
        self::assertFalse($rule->validate(new Document('4', 't', 'Alles über Projekte.'))->isValid());
        self::assertTrue($rule->validate(new Document('5', 't', 'Darüber sprechen.'))->isValid());
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function invalidConfigProvider(): iterable
    {
        yield 'empty list' => [[]];
        yield 'blank word' => [['   ']];
        yield 'non-string word' => [[123]];
    }

    /**
     * @param array<mixed> $words
     */
    #[DataProvider('invalidConfigProvider')]
    public function testRejectsInvalidConfiguration(array $words): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new ProhibitedWordsRule($words);
    }
}
