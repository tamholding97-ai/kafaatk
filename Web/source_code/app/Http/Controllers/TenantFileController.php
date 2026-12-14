<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves uploaded files out of the CURRENT tenant's disk.
 *
 * Two problems this solves at once.
 *
 * 1. Correctness. stancl's FilesystemTenancyBootstrapper relocates each
 *    tenant's disks under storage/tenant<id>/, but `public/storage` is a single
 *    symlink to the CENTRAL storage/app/public. So a /storage/... URL never
 *    resolves a tenant's file - uploads were being written somewhere the web
 *    server does not serve.
 *
 * 2. Authorization. The `public` disk is served directly by the web server
 *    with no auth at all, and filenames are time()+uniqid() - enumerable, not
 *    random. Attendance selfies, ID documents, expense receipts and payslips
 *    were readable by anyone who could guess or harvest a URL
 *    (docs/tenancy-audit.md §12).
 *
 * Routing this through a controller means the request must first resolve a
 * tenant (the `tenant` middleware group) and then be authenticated, and the
 * file is read from that tenant's disk - so a path from another tenant simply
 * does not exist here.
 */
class TenantFileController extends Controller
{
    /**
     * Disks that may be served. `local` is included because it is the private
     * disk; `s3` is excluded because those objects are addressed directly.
     */
    private const SERVEABLE_DISKS = ['public', 'local'];

    public function show(Request $request, string $path): StreamedResponse
    {
        // Reject traversal outright rather than relying on the disk adapter.
        // A stored path is always relative and never needs these.
        if (str_contains($path, '..') || str_starts_with($path, '/')) {
            abort(404);
        }

        $disk = $request->query('disk', 'public');

        if (! in_array($disk, self::SERVEABLE_DISKS, true)) {
            abort(404);
        }

        $storage = Storage::disk($disk);

        // Because tenancy is already initialised, this disk is rooted inside
        // the current tenant's storage. Another tenant's path is simply absent.
        if (! $storage->exists($path)) {
            abort(404);
        }

        return $storage->response($path, null, [
            // These are employee documents and biometric-adjacent photos.
            // Never let a shared cache hold them.
            'Cache-Control' => 'private, max-age=0, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
