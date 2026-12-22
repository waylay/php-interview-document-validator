<?php

declare(strict_types=1);

namespace DocumentValidation;

use DocumentValidation\Contract\DocumentValidatorInterface;
use DocumentValidation\Contract\TenantRuleProviderInterface;
use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;

final class DocumentValidator implements DocumentValidatorInterface
{
    public function __construct(
        private readonly TenantRuleProviderInterface $ruleProvider,
        private readonly bool $stopOnFirstFailure = false,
    ) {
    }

    public function validate(Document $document): ValidationResult
    {
        $rules = $this->ruleProvider->getRulesForTenant($document->tenantId);

        return $this->validateWithRules($document, ...$rules);
    }

    public function validateWithRules(Document $document, ValidationRuleInterface ...$rules): ValidationResult
    {
        $result = ValidationResult::valid();

        foreach ($rules as $rule) {
            $ruleResult = $rule->validate($document);

            if (!$ruleResult->isValid()) {
                $result = $result->merge($ruleResult);

                if ($this->stopOnFirstFailure) {
                    break;
                }
            }
        }

        return $result;
    }
}
