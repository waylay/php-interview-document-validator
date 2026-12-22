<?php

declare(strict_types=1);

namespace DocumentValidation\Rule;

use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;

final class RuleSet implements ValidationRuleInterface
{
    /** @var list<ValidationRuleInterface> */
    private readonly array $rules;

    /**
     * @param array<mixed> $rules
     */
    public function __construct(
        array $rules,
        private readonly bool $stopOnFirstFailure = false,
    ) {
        if ($rules === []) {
            throw new \InvalidArgumentException('RuleSet must contain at least one rule.');
        }

        $normalized = [];
        foreach ($rules as $rule) {
            if (!$rule instanceof ValidationRuleInterface) {
                throw new \InvalidArgumentException('All entries in RuleSet must implement ValidationRuleInterface.');
            }
            $normalized[] = $rule;
        }

        $this->rules = $normalized;
    }

    public function validate(Document $document): ValidationResult
    {
        $result = ValidationResult::valid();

        foreach ($this->getRules() as $rule) {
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

    /**
     * @return list<ValidationRuleInterface>
     */
    public function getRules(): array
    {
        return $this->rules;
    }
}
