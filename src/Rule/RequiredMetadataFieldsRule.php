<?php

declare(strict_types=1);

namespace DocumentValidation\Rule;

use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;

final class RequiredMetadataFieldsRule implements ValidationRuleInterface
{
    /** @var list<string> */
    private readonly array $requiredFields;

    /**
     * @param array<mixed> $requiredFields
     */
    public function __construct(
        array $requiredFields,
        private readonly bool $allowEmptyStrings = false,
    ) {
        if ($requiredFields === []) {
            throw new \InvalidArgumentException('Required metadata fields list cannot be empty.');
        }

        $normalized = [];
        foreach ($requiredFields as $field) {
            if (!is_string($field) || trim($field) === '') {
                throw new \InvalidArgumentException('Each required metadata field name must be a non-empty string.');
            }
            $normalized[] = $field;
        }

        $this->requiredFields = array_values(array_unique($normalized));
    }

    public function validate(Document $document): ValidationResult
    {
        $errors = [];

        foreach ($this->requiredFields as $field) {
            if (!$document->hasMetadata($field)) {
                $errors[] = sprintf("Missing required metadata field '%s'.", $field);
                continue;
            }

            $value = $document->getMetadata($field);

            // Check explicitly instead of using empty() so 0, 0.0, and false remain valid.
            if ($value === null) {
                $errors[] = sprintf("Required metadata field '%s' cannot be null.", $field);
                continue;
            }

            if (is_string($value) && !$this->allowEmptyStrings && trim($value) === '') {
                $errors[] = sprintf("Required metadata field '%s' cannot be empty.", $field);
                continue;
            }

            if (is_array($value) && $value === []) {
                $errors[] = sprintf("Required metadata field '%s' cannot be empty.", $field);
            }
        }

        return ValidationResult::fromErrors($errors);
    }
}
