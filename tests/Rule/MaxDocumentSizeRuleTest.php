<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Rule;

use DocumentValidation\Model\Document;
use DocumentValidation\Rule\MaxDocumentSizeRule;
use PHPUnit\Framework\TestCase;

final class MaxDocumentSizeRuleTest extends TestCase
{
    public function testPassesWhenBelowOrEqualToLimit(): void
    {
        $rule = new MaxDocumentSizeRule(5);

        self::assertTrue($rule->validate(new Document('1', 't', 'hi'))->isValid());
        self::assertTrue($rule->validate(new Document('2', 't', 'hello'))->isValid());
    }

    public function testFailsWhenOneByteOverLimit(): void
    {
        $rule = new MaxDocumentSizeRule(5);
        $result = $rule->validate(new Document('1', 't', 'hello!'));

        self::assertFalse($result->isValid());
        self::assertSame(
            ['Document size of 6 bytes exceeds the maximum allowed size of 5 bytes.'],
            $result->getErrors(),
        );
    }

    public function testZeroByteLimit(): void
    {
        $rule = new MaxDocumentSizeRule(0);

        self::assertTrue($rule->validate(new Document('1', 't', ''))->isValid());
        self::assertFalse($rule->validate(new Document('2', 't', 'x'))->isValid());
    }

    public function testUsesUtf8ByteLength(): void
    {
        $rule = new MaxDocumentSizeRule(4);
        // 'café' is 4 characters but 5 UTF-8 bytes
        $result = $rule->validate(new Document('1', 't', 'café'));

        self::assertFalse($result->isValid());
        self::assertStringContainsString('5 bytes', $result->getErrors()[0]);
    }

    public function testRejectsNegativeLimit(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new MaxDocumentSizeRule(-1);
    }
}
