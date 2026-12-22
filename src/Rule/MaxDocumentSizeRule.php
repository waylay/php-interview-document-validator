<?php

declare(strict_types=1);

namespace DocumentValidation\Rule;

use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;

final class MaxDocumentSizeRule implements ValidationRuleInterface
{
    public function __construct(
        private readonly int $maxBytes,
    ) {
        if ($this->maxBytes < 0) {
            throw new \InvalidArgumentException('Maximum document size cannot be negative.');
        }
    }

    public function validate(Document $document): ValidationResult
    {
        $size = $document->getSizeInBytes();

        if ($size > $this->maxBytes) {
            return ValidationResult::invalid([
                sprintf(
                    'Document size of %d bytes exceeds the maximum allowed size of %d bytes.',
                    $size,
                    $this->maxBytes,
                ),
            ]);
        }

        return ValidationResult::valid();
    }
}
