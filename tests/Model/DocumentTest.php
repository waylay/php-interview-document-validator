<?php

declare(strict_types=1);

namespace DocumentValidation\Tests\Model;

use DocumentValidation\Model\Document;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentTest extends TestCase
{
    public function testValidConstructionAndAccessors(): void
    {
        $document = new Document(
            id: 'doc-1',
            tenantId: 'tenant-a',
            content: 'hello',
            metadata: ['author' => 'Alice', 'empty' => null],
        );

        self::assertSame('doc-1', $document->id);
        self::assertSame('tenant-a', $document->tenantId);
        self::assertSame('hello', $document->content);
        self::assertSame(['author' => 'Alice', 'empty' => null], $document->metadata);
        self::assertSame(5, $document->getSizeInBytes());
        self::assertTrue($document->hasMetadata('author'));
        self::assertTrue($document->hasMetadata('empty'));
        self::assertFalse($document->hasMetadata('missing'));
        self::assertSame('Alice', $document->getMetadata('author'));
        self::assertNull($document->getMetadata('empty', 'fallback'));
        self::assertSame('fallback', $document->getMetadata('missing', 'fallback'));
    }

    public function testAllowsEmptyContentAndDefaultMetadata(): void
    {
        $document = new Document('doc-empty', 'tenant-a', '');

        self::assertSame('', $document->content);
        self::assertSame([], $document->metadata);
        self::assertSame(0, $document->getSizeInBytes());
    }

    public function testByteSizeCountsUtf8Bytes(): void
    {
        $document = new Document('doc-utf8', 'tenant-a', 'café');

        self::assertSame(5, $document->getSizeInBytes());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function blankIdentifiersProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'spaces only' => ['   '];
        yield 'tabs and newlines' => ["\t\n"];
    }

    #[DataProvider('blankIdentifiersProvider')]
    public function testRejectsEmptyDocumentId(string $id): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Document($id, 'tenant-a', 'content');
    }

    #[DataProvider('blankIdentifiersProvider')]
    public function testRejectsEmptyTenantId(string $tenantId): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Document('doc-1', $tenantId, 'content');
    }
}
