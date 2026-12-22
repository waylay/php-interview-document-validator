<?php

declare(strict_types=1);

namespace DocumentValidation\Rule;

use DocumentValidation\Contract\ValidationRuleInterface;
use DocumentValidation\Model\Document;
use DocumentValidation\Model\ValidationResult;

final class ProhibitedWordsRule implements ValidationRuleInterface
{
    /** @var list<string> */
    private readonly array $prohibitedWords;

    /**
     * @param array<mixed> $prohibitedWords
     */
    public function __construct(
        array $prohibitedWords,
        private readonly bool $caseSensitive = false,
        private readonly bool $wholeWordOnly = true,
    ) {
        if ($prohibitedWords === []) {
            throw new \InvalidArgumentException('Prohibited words list cannot be empty.');
        }

        $deduplicated = [];
        $seen = [];

        foreach ($prohibitedWords as $word) {
            if (!is_string($word) || trim($word) === '') {
                throw new \InvalidArgumentException('Each prohibited word must be a non-empty string.');
            }

            $key = $this->caseSensitive ? $word : mb_strtolower($word, 'UTF-8');
            if (array_key_exists($key, $seen)) {
                continue;
            }

            $seen[$key] = true;
            $deduplicated[] = $word;
        }

        $this->prohibitedWords = $deduplicated;
    }

    public function validate(Document $document): ValidationResult
    {
        if ($document->content === '') {
            return ValidationResult::valid();
        }

        $errors = [];

        foreach ($this->prohibitedWords as $word) {
            if ($this->containsWord($document->content, $word)) {
                $errors[] = sprintf("Document content contains prohibited word '%s'.", $word);
            }
        }

        return ValidationResult::fromErrors($errors);
    }

    private function containsWord(string $content, string $word): bool
    {
        if ($this->wholeWordOnly) {
            // Use Unicode letter/digit lookarounds instead of \b so phrases and symbols (e.g. C++) still match cleanly.
            $flags = $this->caseSensitive ? 'u' : 'ui';
            $pattern = '/(?<![\p{L}\p{N}_])' . preg_quote($word, '/') . '(?![\p{L}\p{N}_])/' . $flags;

            return preg_match($pattern, $content) === 1;
        }

        return $this->caseSensitive
            ? str_contains($content, $word)
            : mb_stripos($content, $word, 0, 'UTF-8') !== false;
    }
}
