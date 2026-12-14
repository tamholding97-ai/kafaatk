<?php

// Is uploaded tenant data - attendance selfies, ID documents, payslips -
// actually separated per tenant, and is it reachable without authorization?
//
// Audit §12: uploads land in a flat `uploads/Y/m/d/...` tree on the `public`
// disk with enumerable time()+uniqid() filenames, served straight by the web
// server with no controller, no auth and no signed URL.

use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Storage;

function ok(string $label, bool $pass, string $detail = ''): void
{
    echo ($pass ? '  PASS  ' : '  FAIL  ').str_pad($label, 50).$detail.PHP_EOL;
    if (! $pass) {
        $GLOBALS['failures'] = ($GLOBALS['failures'] ?? 0) + 1;
    }
}
$GLOBALS['failures'] = 0;

$acme = Tenant::find('acme');
$globex = Tenant::find('globex');

echo PHP_EOL.'=== 1. storage roots are per-tenant ==='.PHP_EOL;

$centralRoot = storage_path();

tenancy()->initialize($acme);
$acmeStorage = storage_path();
$acmePublicRoot = config('filesystems.disks.public.root');
tenancy()->end();

tenancy()->initialize($globex);
$globexStorage = storage_path();
$globexPublicRoot = config('filesystems.disks.public.root');
tenancy()->end();

ok('storage_path differs per tenant', $acmeStorage !== $globexStorage,
    basename($acmeStorage).' vs '.basename($globexStorage));
ok('public disk root differs per tenant', $acmePublicRoot !== $globexPublicRoot,
    basename(dirname($acmePublicRoot, 2)).' vs '.basename(dirname($globexPublicRoot, 2)));
ok('central root restored after revert', storage_path() === $centralRoot, basename(storage_path()));

echo PHP_EOL.'=== 2. a tenant cannot read another tenant\'s upload ==='.PHP_EOL;

// Tenant storage roots live on disk and survive between runs, so clear the
// probe first. Without this the check reads a PREVIOUS run's file and reports
// a cross-tenant leak that is really just stale state.
foreach ([$acme, $globex] as $t) {
    tenancy()->initialize($t);
    Storage::disk('public')->delete('uploads/probe/secret.txt');
    tenancy()->end();
}

tenancy()->initialize($acme);
Storage::disk('public')->put('uploads/probe/secret.txt', 'ACME-PAYSLIP');
$acmeSees = Storage::disk('public')->get('uploads/probe/secret.txt');
tenancy()->end();

tenancy()->initialize($globex);
$globexSees = Storage::disk('public')->exists('uploads/probe/secret.txt');
Storage::disk('public')->put('uploads/probe/secret.txt', 'GLOBEX-PAYSLIP');
tenancy()->end();

tenancy()->initialize($acme);
$acmeStillOwn = Storage::disk('public')->get('uploads/probe/secret.txt');
tenancy()->end();

ok('acme reads its own file', $acmeSees === 'ACME-PAYSLIP', (string) $acmeSees);
ok('globex does NOT see acme file', $globexSees === false, var_export($globexSees, true));
ok('same path, different content per tenant', $acmeStillOwn === 'ACME-PAYSLIP', (string) $acmeStillOwn);

echo PHP_EOL.'=== 3. files are not world-readable via the public symlink ==='.PHP_EOL;

// public/storage is symlinked to storage/app/public (the CENTRAL root). The
// filesystem bootstrapper moves each tenant's public disk under
// storage/<suffix><tenant>/app/public, which the symlink does not follow - so
// a tenant upload must NOT be reachable through the shared symlink.
$symlinkTarget = public_path('storage/uploads/probe/secret.txt');
ok('tenant upload not exposed under public/storage', ! file_exists($symlinkTarget),
    $symlinkTarget);

echo PHP_EOL.'=== 4. URLs go through the authenticated tenant file route ==='.PHP_EOL;

tenancy()->initialize($acme);
$url = getFilePath(json_encode(['disk' => 'public', 'file' => 'uploads/probe/secret.txt']));
$s3Url = getFilePath(json_encode(['disk' => 's3', 'file' => 'uploads/probe/secret.txt']));
tenancy()->end();

ok('URL is not the unreachable /storage path', ! str_contains($url, '/storage/'), $url);
ok('URL uses the authorizing file route', str_contains($url, '/files/'), $url);
ok('s3 objects returned untouched', $s3Url === 'uploads/probe/secret.txt', $s3Url);

// The route must require auth; an anonymous request must not stream the file.
$route = collect(Illuminate\Support\Facades\Route::getRoutes())
    ->first(fn ($r) => $r->getName() === 'tenant.file');
ok('file route exists', $route !== null);
ok('file route requires auth', $route && in_array('auth', $route->gatherMiddleware(), true),
    $route ? implode(',', $route->gatherMiddleware()) : '');
ok('file route is tenant-scoped', $route && in_array('tenant', $route->gatherMiddleware(), true));

echo PHP_EOL.'=== 5. static theme assets resolve on the tenant host ==='.PHP_EOL;

/*
 * Regression guard for a total UI failure.
 *
 * stancl's `tenancy.filesystem.asset_helper_tenancy` rewrites the asset() root
 * to route('stancl.tenancy.asset') inside a tenant, so asset('assets/x.css')
 * became https://<tenant>/tenancy/assets/assets/x.css - served out of the
 * tenant's storage/app/public, where this app's 17 MB of shipped theme files do
 * not live and never will. Every one of the ~139 asset() calls 404'd, so every
 * tenant page rendered with no CSS and no JS, and the login form's
 * device-uuid.min.js never loaded - which made the login POST fail validation
 * with "The device id required".
 *
 * Nothing else caught it, because provisioning, routing, TLS and isolation were
 * all fine. The page was simply unusable.
 */
tenancy()->initialize($acme);
$themeUrl = asset('assets/js/device-uuid.min.js');
$fallbackAvatar = getFallbackImage('avatar');
tenancy()->end();

ok('asset() does not route through /tenancy/assets',
    ! str_contains($themeUrl, '/tenancy/assets'), $themeUrl);
ok('asset() points at the public theme path',
    str_contains($themeUrl, '/assets/js/device-uuid.min.js'), $themeUrl);
ok('the fallback avatar is a plain public asset too',
    ! str_contains($fallbackAvatar, '/tenancy/assets'), $fallbackAvatar);

// The file it names must actually be on disk, or the guard above is vacuous.
ok('the referenced theme file exists in public/',
    is_file(base_path('public/assets/js/device-uuid.min.js')));

/*
 * Turning the asset helper off must not have loosened file isolation: uploaded
 * files are addressed by route('tenant.file'), and the per-tenant disk roots
 * asserted in section 1 come from a different code path in the same
 * bootstrapper. Re-assert the separation here so the two can never be conflated.
 */
tenancy()->initialize($acme);
$acmeFileUrl = tenantFileUrl('uploads/probe.png');
$acmeRoot = config('filesystems.disks.public.root');
tenancy()->end();

tenancy()->initialize($globex);
$globexRoot = config('filesystems.disks.public.root');
tenancy()->end();

ok('uploaded files still use the authorised tenant.file route',
    str_contains($acmeFileUrl, '/files/uploads/probe.png')
        && ! str_contains($acmeFileUrl, '/tenancy/assets'),
    $acmeFileUrl);
// Full roots, not basename(): both end in "public", so a basename comparison
// would print an identical-looking detail for two genuinely different paths.
ok('per-tenant disk roots survive the asset change', $acmeRoot !== $globexRoot,
    str_replace(base_path().'/', '', (string) $acmeRoot).' vs '
        .str_replace(base_path().'/', '', (string) $globexRoot));

echo PHP_EOL.'=== 6. no unauthenticated back door to tenant files ==='.PHP_EOL;

/*
 * stancl registers GET /tenancy/assets/{path} whose only middleware is
 * InitializeTenancyByDomain - no auth, no authorization. It streams anything
 * under the tenant's `public` disk, which is precisely where this application
 * puts attendance selfies, employee ID documents and payslips, under guessable
 * time()+uniqid() names.
 *
 * It therefore re-opened the hole TenantFileController exists to close. Proven
 * against production before it was disabled: a probe file was returned in full
 * to an anonymous GET at /tenancy/assets/uploads/<name>, while /files/<name>
 * redirected to login. config/tenancy.php 'routes' => false removes it.
 */
$assetRoute = collect(Illuminate\Support\Facades\Route::getRoutes())
    ->first(fn ($r) => $r->getName() === 'stancl.tenancy.asset');

ok('the unauthenticated tenancy asset route is not registered', $assetRoute === null,
    $assetRoute ? 'STILL REGISTERED: '.$assetRoute->uri() : 'absent');

// And prove it end to end: write a file to one tenant's disk, then ask for it
// over HTTP with no session. It must not come back.
tenancy()->initialize($acme);
Storage::disk('public')->put('uploads/verify-probe.txt', 'PRIVATE');
tenancy()->end();

$probe = Illuminate\Http\Request::create(
    'http://acme.'.config('tenancy_domains.root').'/tenancy/assets/uploads/verify-probe.txt', 'GET'
);
$probeResponse = app()->handle($probe);

ok('an anonymous request for a tenant file is refused',
    $probeResponse->getStatusCode() !== 200
        || ! str_contains((string) $probeResponse->getContent(), 'PRIVATE'),
    'status='.$probeResponse->getStatusCode());

// The app's own route must still refuse anonymous access to the same file.
$viaApp = app()->handle(Illuminate\Http\Request::create(
    'http://acme.'.config('tenancy_domains.root').'/files/uploads/verify-probe.txt', 'GET'
));
ok('the authenticated file route also refuses anonymous', $viaApp->getStatusCode() !== 200,
    'status='.$viaApp->getStatusCode());

tenancy()->initialize($acme);
Storage::disk('public')->delete('uploads/verify-probe.txt');
tenancy()->end();

echo PHP_EOL.'=== 7. tenant branding renders on the tenant host ==='.PHP_EOL;

/*
 * The brand colours live in brand_settings and reach the page as CSS custom
 * properties. That block used to be inline in layouts/inc/stylesheet.blade.php,
 * which ONLY the authenticated layout includes - so the login page, the first
 * screen anyone sees, always rendered in the vendor's default purple regardless
 * of what the tenant had configured. It is now a shared partial included by the
 * guest and fullpage layouts too.
 */
$loginHtml = (string) app()->handle(
    Illuminate\Http\Request::create('http://acme.'.config('tenancy_domains.root').'/login', 'GET')
)->getContent();

ok('the login page emits the brand CSS variables',
    str_contains($loginHtml, '--primary-color:'));
ok('and the brand button colour', str_contains($loginHtml, '--ot-primary-btn:'));

/*
 * Branding must not be addressed on the CENTRAL host. globalSetting() falls
 * back to Storage::url(), which builds env('APP_URL').'/storage/...' - the
 * central domain - and cannot reach tenant storage. The seeded defaults are
 * root-relative paths precisely to avoid that.
 */
tenancy()->initialize($acme);
$logo = globalSetting('logo', 'brand');
$favicon = globalSetting('favicon', 'brand');
tenancy()->end();

ok('the seeded logo is a root-relative path', is_string($logo) && str_starts_with($logo, '/assets/'),
    is_string($logo) ? $logo : gettype($logo));
ok('the seeded favicon is a root-relative path', is_string($favicon) && str_starts_with($favicon, '/assets/'),
    is_string($favicon) ? $favicon : gettype($favicon));
ok('branding is not pinned to the central host',
    is_string($logo) && ! str_contains($logo, config('tenancy_domains.root')), (string) $logo);

// The files those paths name must exist, or the assertions above are vacuous.
foreach (['logo' => $logo, 'favicon' => $favicon] as $label => $path) {
    ok("the {$label} file exists in public/", is_string($path) && is_file(base_path('public'.$path)),
        (string) $path);
}

echo PHP_EOL;
echo $GLOBALS['failures'] === 0
    ? 'ALL STORAGE CHECKS PASSED'.PHP_EOL
    : "{$GLOBALS['failures']} STORAGE CHECK(S) FAILED".PHP_EOL;
