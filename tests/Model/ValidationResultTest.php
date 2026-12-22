<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Model;

use DocumentValidation\Model\ValidationResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ValidationResultTest extends TestCase
{
    public function testValidFactory(): void
    {
        $result = ValidationResult::valid();

        self::assertTrue($result->isValid);
        self::assertTrue($result->isValid());
        self::assertSame([], $result->errors);
        self::assertSame([], $result->getErrors());
    }

    public function testInvalidFactoryNormalizesListKeys(): void
    {
        $result = ValidationResult::invalid([2 => 'First error', 5 => 'Second error']);

        self::assertFalse($result->isValid);
        self::assertFalse($result->isValid());
        self::assertSame(['First error', 'Second error'], $result->getErrors());
    }

    public function testFromErrorsReturnsValidWhenEmpty(): void
    {
        $result = ValidationResult::fromErrors([]);

        self::assertTrue($result->isValid());
        self::assertSame([], $result->getErrors());
    }

    public function testFromErrorsReturnsInvalidWhenNonEmpty(): void
    {
        $result = ValidationResult::fromErrors(['Boom']);

        self::assertFalse($result->isValid());
        self::assertSame(['Boom'], $result->getErrors());
    }

    public function testMergeCombinationsPreserveOrderAndImmutability(): void
    {
        $valid = ValidationResult::valid();
        $invalidA = ValidationResult::invalid(['Error A']);
        $invalidB = ValidationResult::invalid(['Error B', 'Error C']);

        self::assertTrue($valid->merge($valid)->isValid());

        $mergedValidInvalid = $valid->merge($invalidA);
        self::assertFalse($mergedValidInvalid->isValid());
        self::assertSame(['Error A'], $mergedValidInvalid->getErrors());

        $mergedInvalid = $invalidA->merge($invalidB);
        self::assertFalse($mergedInvalid->isValid());
        self::assertSame(['Error A', 'Error B', 'Error C'], $mergedInvalid->getErrors());
        self::assertSame(['Error A'], $invalidA->getErrors());
    }

    public function testInvalidRejectsEmptyErrorList(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ValidationResult::invalid([]);
    }

    /**
     * @return iterable<string, array{array<mixed>}>
     */
    public static function badErrorEntriesProvider(): iterable
    {
        yield 'empty string' => [['']];
        yield 'whitespace string' => [['   ']];
        yield 'integer entry' => [[123]];
        yield 'null entry' => [[null]];
    }

    /**
     * @param array<mixed> $errors
     */
    #[DataProvider('badErrorEntriesProvider')]
    public function testInvalidRejectsMalformedErrorMessages(array $errors): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ValidationResult::invalid($errors);
    }
}
