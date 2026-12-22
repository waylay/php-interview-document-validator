# Multi-Tenant Document Validator

PHP 8.1+ validation component for a multi-tenant document platform where each tenant configures its own validation rules.

## Design Reasoning

The component is built around three small interfaces (`ValidationRuleInterface`, `TenantRuleProviderInterface`, and `DocumentValidatorInterface`) so new rules or a database-backed rule provider can be plugged in without touching `DocumentValidator`. I injected `TenantRuleProviderInterface` into `DocumentValidator` instead of making callers fetch and pass rules every time. That keeps controllers and workers to a single dependency and prevents accidentally applying one tenant's rules to another, while `validateWithRules()` is still there for ad-hoc or draft rules. `RuleSet` implements the same rule interface so shared rule bundles can be reused across tenants.

`Document` and `ValidationResult` are immutable, so rules can run in any order without side effects. `ValidationResult` uses `valid()`, `invalid()`, and `fromErrors()` factories so `isValid` and `errors` always stay in sync. By default, validation runs every rule and merges all error messages into one result, with an optional `stopOnFirstFailure` flag when short-circuiting makes more sense.

A few common edge cases are handled directly. Unregistered tenants throw `UnknownTenantException` rather than silently passing, but a tenant registered with no rules is allowed. Document size is measured in bytes (`strlen`) so UTF-8 content is counted accurately. `RequiredMetadataFieldsRule` avoids `empty()` so `0` and `false` remain valid values, `AllowedMetadataValuesRule` uses strict matching and ignores missing or `null` fields so presence stays a separate check, and `ProhibitedWordsRule` matches whole words by default so blocking `secret` doesn't trip on `secretary`.

## Adding a New Rule

Implement `ValidationRuleInterface` and register the rule for any tenant. No changes to `DocumentValidator` are needed:

```php
final class MinDocumentSizeRule implements ValidationRuleInterface
{
    public function __construct(private readonly int $minBytes) {}

    public function validate(Document $document): ValidationResult
    {
        return $document->getSizeInBytes() < $this->minBytes
            ? ValidationResult::invalid(["Document must be at least {$this->minBytes} bytes."])
            : ValidationResult::valid();
    }
}
```

## Running Locally

Install dependencies:
```bash
composer install
```

Run the test suite:
```bash
vendor/bin/phpunit
```

Run the integration example:
```bash
php examples/validate_documents.php
```
