<?php

declare(strict_types=1);

namespace DocumentValidation\Rule;

use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;

final class AllowedMetadataValuesRule implements ValidationRuleInterface
{
    /** @var list<mixed> */
    private readonly array $allowedValues;

    /**
     * @param array<mixed> $allowedValues
     */
    public function __construct(
        private readonly string $field,
        array $allowedValues,
    ) {
        if (trim($this->field) === '') {
            throw new \InvalidArgumentException('Metadata field name cannot be empty.');
        }

        if ($allowedValues === []) {
            throw new \InvalidArgumentException('Allowed metadata values list cannot be empty.');
        }

        $deduplicated = [];
        foreach ($allowedValues as $value) {
            if (!in_array($value, $deduplicated, true)) {
                $deduplicated[] = $value;
            }
        }

        $this->allowedValues = $deduplicated;
    }

    public function validate(Document $document): ValidationResult
    {
        if (!$document->hasMetadata($this->field)) {
            return ValidationResult::valid();
        }

        $value = $document->getMetadata($this->field);

        if ($value === null) {
            return ValidationResult::valid();
        }

        if (!in_array($value, $this->allowedValues, true)) {
            $allowedList = implode(', ', array_map($this->formatValue(...), $this->allowedValues));

            return ValidationResult::invalid([
                sprintf(
                    "Metadata field '%s' has invalid value %s. Allowed values: %s.",
                    $this->field,
                    $this->formatValue($value),
                    $allowedList,
                ),
            ]);
        }

        return ValidationResult::valid();
    }

    private function formatValue(mixed $value): string
    {
        if (is_string($value)) {
            return sprintf("'%s'", $value);
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        if ($value === null) {
            return 'null';
        }

        $encoded = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $encoded !== false ? $encoded : get_debug_type($value);
    }
}
