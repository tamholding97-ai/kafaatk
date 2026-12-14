<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validates a requested tenant subdomain.
 *
 * Format rules are kept identical to the identifier rules enforced by
 * App\Services\Tenancy\TenantProvisioner, because the subdomain becomes the
 * database name. Anything this rule accepts must be safe to interpolate into
 * `CREATE DATABASE tenant_<id>`; database names cannot be bound as parameters.
 *
 * Uniqueness against existing tenants is deliberately NOT checked here - that
 * belongs to a database-backed rule in the signup flow (Phase 3), so this rule
 * stays usable in contexts with no central connection (tests, CLI validation).
 */
class AvailableSubdomain implements ValidationRule
{
    /**
     * Marks the rule implicit so empty values still reach validate(). Laravel
     * skips a non-implicit rule when the value is empty, which would let an
     * empty subdomain through whenever the caller forgot a separate `required`
     * - and an empty string is exactly the input that must never reach
     * `CREATE DATABASE tenant_`.
     */
    public bool $implicit = true;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || $value === '') {
            $fail('The :attribute is required and must be a string.');

            return;
        }

        // Deliberately NOT normalised. The validated string is the exact string
        // that becomes `tenant_<id>`, so accepting "Acme" here while the caller
        // interpolates the raw value would defeat the whole check. Callers must
        // lowercase and trim before validating.
        $subdomain = $value;

        if (! preg_match(config('tenancy_domains.pattern'), $subdomain)) {
            $fail('The :attribute must be 2-40 characters, start with a letter, and contain only lowercase letters, numbers and underscores.');

            return;
        }

        if (in_array($subdomain, array_map('strtolower', config('tenancy_domains.reserved', [])), true)) {
            $fail('The :attribute ":input" is reserved and cannot be used.');

            return;
        }

        foreach (config('tenancy_domains.reserved_patterns', []) as $pattern) {
            if (preg_match($pattern, $subdomain)) {
                $fail('The :attribute ":input" is reserved and cannot be used.');

                return;
            }
        }
    }
}
