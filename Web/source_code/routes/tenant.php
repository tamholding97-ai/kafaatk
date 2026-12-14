<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| INTENTIONALLY EMPTY.
|
| This is stancl/tenancy's scaffold file. It shipped with a sample route:
|
|     Route::get('/', fn () => 'This is your multi-tenant application. '
|         .'The id of the current tenant is '.tenant('id'));
|
| TenancyServiceProvider::mapRoutes() registers this file from inside
| $app->booted(), which runs AFTER the route files in bootstrap/app.php. The
| sample route was therefore registered last and won the lookup for `/` - so
| every customer visiting their own workspace root was shown a developer
| placeholder naming their tenant id, instead of their company's landing page.
|
| It also declared its own middleware stack (InitializeTenancyByDomain +
| PreventAccessFromCentralDomains only), bypassing EnsureTenantContext and
| EnsureTenantIsActive - making it the one tenant-facing route with no
| fail-closed backstop and no suspension check.
|
| The tenant application's routes live in routes/web.php and the five other
| files registered in bootstrap/app.php, all behind the `tenant` middleware
| group. Add tenant routes there, not here.
|
| The file is kept rather than deleted because mapRoutes() guards on
| file_exists(); an empty file is the supported way to opt out.
|
*/
