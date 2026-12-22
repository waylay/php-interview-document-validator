<?php

declare(strict_types=1);

namespace DocumentValidation\Model;

final class ValidationResult
{
    /** @var list<string> */
    public readonly array $errors;

    /**
     * @param array<int, string> $errors
     */
    private function __construct(
        public readonly bool $isValid,
        array $errors,
    ) {
        $this->errors = array_values($errors);
    }

    public static function valid(): self
    {
        return new self(true, []);
    }

    /**
     * @param array<mixed> $errors
     */
    public static function invalid(array $errors): self
    {
        if ($errors === []) {
            throw new \InvalidArgumentException('An invalid ValidationResult must contain at least one error message.');
        }

        $normalized = [];
        foreach ($errors as $error) {
            if (!is_string($error) || trim($error) === '') {
                throw new \InvalidArgumentException('Validation error messages must be non-empty strings.');
            }
            $normalized[] = $error;
        }

        return new self(false, $normalized);
    }

    /**
     * @param array<mixed> $errors
     */
    public static function fromErrors(array $errors): self
    {
        if ($errors === []) {
            return self::valid();
        }

        return self::invalid($errors);
    }

    public function isValid(): bool
    {
        return $this->isValid;
    }

    /**
     * @return list<string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    public function merge(self $other): self
    {
        return self::fromErrors([...$this->errors, ...$other->errors]);
    }
}
