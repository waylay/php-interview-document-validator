<?php

declare(strict_types=1);

namespace DocumentValidation\Model;

final class Document
{
    /**
     * @param array<string, mixed> $metadata
     */
    public function __construct(
        public readonly string $id,
        public readonly string $tenantId,
        public readonly string $content,
        public readonly array $metadata = [],
    ) {
        if (trim($this->id) === '') {
            throw new \InvalidArgumentException('Document ID cannot be empty.');
        }

        if (trim($this->tenantId) === '') {
            throw new \InvalidArgumentException('Tenant ID cannot be empty.');
        }
    }

    public function getSizeInBytes(): int
    {
        return strlen($this->content);
    }

    public function hasMetadata(string $key): bool
    {
        return array_key_exists($key, $this->metadata);
    }

    public function getMetadata(string $key, mixed $default = null): mixed
    {
        return $this->hasMetadata($key) ? $this->metadata[$key] : $default;
    }
}
