<?php

declare(strict_types=1);

/**
 * Integration example showing how to configure per-tenant validation rules,
 * inspect the rules for a tenant, and validate documents with success/error handling.
 */

require __DIR__ . '/../vendor/autoload.php';

use DocumentValidation\DocumentValidator;
use DocumentValidation\Exception\UnknownTenantException;
use DocumentValidation\Model\Document;
use DocumentValidation\Provider\TenantRuleRegistry;
use DocumentValidation\Rule\AllowedMetadataValuesRule;
use DocumentValidation\Rule\MaxDocumentSizeRule;
use DocumentValidation\Rule\ProhibitedWordsRule;
use DocumentValidation\Rule\RequiredMetadataFieldsRule;
use DocumentValidation\Rule\RuleSet;

// Configure validation rules per tenant using an in-memory registry since this example has no database.
$ruleRegistry = new TenantRuleRegistry([
    // Strict tenant: size cap, required metadata, category allowlist, and blocked words
    'finance-corp' => [
        new RuleSet([
            new MaxDocumentSizeRule(maxBytes: 100),
            new RequiredMetadataFieldsRule(['author', 'category']),
        ]),
        new AllowedMetadataValuesRule('category', ['policy', 'report', 'invoice']),
        new ProhibitedWordsRule(['confidential', 'secret']),
    ],
    // Relaxed tenant: higher size limit and only requires a "source" metadata field
    'marketing-hub' => [
        new MaxDocumentSizeRule(maxBytes: 500),
        new RequiredMetadataFieldsRule(['source']),
    ],
]);

// Create the validator using the tenant rule registry. 
// This allows the validator to dynamically load rules for each document's tenant.
// In a production system, this could be a database-backed provider that loads rules on demand for each tenant. 
$validator = new DocumentValidator($ruleRegistry);

// Determine/show which rules apply for each configured tenant ID
foreach (['finance-corp', 'marketing-hub'] as $tenantId) {
    $activeRules = $ruleRegistry->getRulesForTenant($tenantId);

    echo sprintf("Rules configured for '%s' (%d):\n", $tenantId, count($activeRules));
    foreach ($activeRules as $rule) {
        if ($rule instanceof RuleSet) {
            echo sprintf("  - RuleSet (%d rules):\n", count($rule->getRules()));
            foreach ($rule->getRules() as $nestedRule) {
                echo sprintf("    - %s\n", $nestedRule::class);
            }
        } else {
            echo sprintf("  - %s\n", $rule::class);
        }
    }
    echo "\n";
}

// Prepare sample documents covering valid, multi-rule failure, individual tenant validation, and unknown tenant
$documents = [
    // Valid document for finance-corp: under 100 bytes, valid metadata, clean content
    new Document(
        id: 'doc-101',
        tenantId: 'finance-corp',
        content: 'Quarterly operational summary for Q4.',
        metadata: ['author' => 'Jane Doe', 'category' => 'report'],
    ),

    // Invalid document for finance-corp: too large, blank author, invalid category, blocked words
    new Document(
        id: 'doc-102',
        tenantId: 'finance-corp',
        content: str_repeat('This contains a confidential secret draft. ', 4),
        metadata: ['author' => '   ', 'category' => 'personal'],
    ),

    // Valid document for marketing-hub: would fail finance-corp rules, but passes marketing-hub rules
    new Document(
        id: 'doc-103',
        tenantId: 'marketing-hub',
        content: 'Campaign brief with a confidential launch date.',
        metadata: ['source' => 'cms-upload'],
    ),

    // Unknown tenant: no configuration registered, triggers UnknownTenantException
    new Document(
        id: 'doc-104',
        tenantId: 'unregistered-tenant',
        content: 'Uploaded by a tenant without validation rules configured.',
        metadata: [],
    ),
];

// Validate each document and handle both valid results and error cases
foreach ($documents as $document) {
    echo sprintf("Validating %s (tenant: %s): ", $document->id, $document->tenantId);

    try {
        $result = $validator->validate($document);

        if ($result->isValid()) {
            echo "PASS\n";
        } else {
            echo sprintf("FAIL (%d validation errors)\n", count($result->getErrors()));
            foreach ($result->getErrors() as $error) {
                echo sprintf("  - %s\n", $error);
            }
        }
    } catch (UnknownTenantException $exception) {
        echo sprintf("ERROR - %s\n", $exception->getMessage());
    }
}
