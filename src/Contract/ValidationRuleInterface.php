<?php

declare(strict_types=1);

namespace DocumentValidation\Contract;

use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;

interface ValidationRuleInterface
{
    public function validate(Document $document): ValidationResult;
}
