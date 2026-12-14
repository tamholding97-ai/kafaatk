<?php

/*
 * config/tenancy.php and config/tenancy_domains.php both list the hostnames
 * that are "central" (the apex application) rather than a tenant. They cannot
 * read each other: Laravel loads config files alphabetically, so tenancy.php is
 * evaluated before tenancy_domains.php and a config() lookup across them
 * silently returns an empty array. Both derive from TENANCY_ROOT_DOMAIN
 * independently instead.
 *
 * That duplication is the hazard. If the two lists ever disagree, a hostname
 * can be central to one subsystem and a tenant to the other:
 *
 *   - present in tenancy.php only       -> stancl treats it as central, but
 *                                          AvailableSubdomain would let a
 *                                          customer register it as a workspace
 *   - present in tenancy_domains only   -> the route group gets no ->domain()
 *                                          entry, so routes/central.php is
 *                                          never registered for that host and
 *                                          the apex falls through to the
 *                                          tenant stack
 *
 * config/tenancy.php has long carried a comment claiming "the test `central
 * domains stay in sync` asserts they cannot drift". No such test existed until
 * 2026-10-08. This is it.
 */

it('central domains stay in sync', function () {
    $stancl = config('tenancy.central_domains');
    $ours = config('tenancy_domains.central');

    expect($stancl)->toBeArray()->not->toBeEmpty()
        ->and($ours)->toBeArray()->not->toBeEmpty();

    // tenancy.php additionally carries the loopback hosts for local work.
    // Those are legitimately absent from tenancy_domains.php, so compare only
    // the real, routable hostnames.
    $loopback = ['127.0.0.1', 'localhost'];

    $routable = array_values(array_diff($stancl, $loopback));
    sort($routable);

    $expected = array_values(array_unique($ours));
    sort($expected);

    expect($routable)->toBe($expected);
});

it('treats the configured root domain and its www host as central', function () {
    $root = config('tenancy_domains.root');

    expect($root)->toBeString()->not->toBeEmpty()
        ->and(config('tenancy.central_domains'))->toContain($root)
        ->and(config('tenancy.central_domains'))->toContain('www.'.$root)
        ->and(config('tenancy_domains.central'))->toContain($root)
        ->and(config('tenancy_domains.central'))->toContain('www.'.$root);
});

it('never lets a central hostname be registered as a workspace', function () {
    $root = config('tenancy_domains.root');

    // Every central host that sits directly under the root domain must have its
    // label reserved, or a customer could claim the hostname the central app
    // already answers on.
    foreach (config('tenancy_domains.central') as $host) {
        if ($host === $root) {
            continue; // the apex itself has no label to reserve
        }

        expect(str_ends_with($host, '.'.$root))->toBeTrue(
            "Central host [{$host}] is not under the root domain [{$root}]; "
            .'this test cannot prove its label is reserved.'
        );

        $label = substr($host, 0, -(strlen($root) + 1));

        $passes = \Illuminate\Support\Facades\Validator::make(
            ['subdomain' => $label],
            ['subdomain' => [new \App\Rules\AvailableSubdomain]]
        )->passes();

        expect($passes)->toBeFalse(
            "Central host [{$host}] has label [{$label}], which AvailableSubdomain "
            .'accepts. A customer could register it and shadow the central app.'
        );
    }
});
