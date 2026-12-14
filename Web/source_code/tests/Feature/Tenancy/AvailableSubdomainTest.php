<?php

use App\Rules\AvailableSubdomain;
use Illuminate\Support\Facades\Validator;

function validateSubdomain(string $value): bool
{
    return Validator::make(
        ['subdomain' => $value],
        ['subdomain' => [new AvailableSubdomain]]
    )->passes();
}

it('accepts a normal company subdomain', function (string $subdomain) {
    expect(validateSubdomain($subdomain))->toBeTrue();
})->with(['acme', 'globex', 'acme_industrial', 'company123', 'a1']);

it('rejects the reserved subdomains named in the brief', function (string $subdomain) {
    expect(validateSubdomain($subdomain))->toBeFalse();
})->with(['www', 'api', 'admin', 'mail', 'app']);

it('rejects infrastructure and impersonation-risk subdomains', function (string $subdomain) {
    expect(validateSubdomain($subdomain))->toBeFalse();
})->with(['billing', 'support', 'login', 'smtp', 'cdn', 'staging', 'kafaatk']);

it('rejects numbered variants of reserved names', function (string $subdomain) {
    expect(validateSubdomain($subdomain))->toBeFalse();
})->with(['www2', 'api3', 'admin1']);

it('rejects punycode to block homograph phishing', function () {
    expect(validateSubdomain('xn--80ak6aa92e'))->toBeFalse();
});

it('rejects anything unsafe to interpolate into a database name', function (string $subdomain) {
    expect(validateSubdomain($subdomain))->toBeFalse();
})->with([
    'bad-id',                 // hyphen
    'Bad',                    // uppercase
    '1acme',                  // leading digit
    'a',                      // too short
    'acme; DROP DATABASE x',  // injection attempt
    'acme`',
    'acme space',
    '',
    str_repeat('a', 41),      // too long for the tenant_ prefix
]);

it('rejects uppercase outright rather than silently normalising it', function () {
    // The validated string is the one interpolated into `tenant_<id>`, so the
    // rule must not accept "Admin" by lowercasing it internally - the caller
    // would still hold the original. Callers normalise first, then validate.
    expect(validateSubdomain('ADMIN'))->toBeFalse()
        ->and(validateSubdomain('Admin'))->toBeFalse()
        ->and(validateSubdomain('Acme'))->toBeFalse()
        ->and(validateSubdomain('acme'))->toBeTrue();
});

it('keeps the rule pattern in sync with the provisioner', function () {
    // Both must agree, or validation could accept an identifier the
    // provisioner then refuses (or worse, one it should have refused).
    $reflection = new ReflectionClass(App\Services\Tenancy\TenantProvisioner::class);

    expect($reflection->getConstant('ID_PATTERN'))
        ->toBe(config('tenancy_domains.pattern'));
});
