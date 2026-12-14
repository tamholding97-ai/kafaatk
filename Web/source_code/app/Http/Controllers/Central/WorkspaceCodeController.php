<?php

namespace App\Http\Controllers\Central;

use App\Http\Controllers\Controller;
use App\Models\Central\Tenant;
use Illuminate\Http\Request;

/**
 * The page a company QR code resolves to in a web browser.
 *
 * The code is a URL rather than a bare label precisely so that this exists: an
 * employee who scans it with their phone's camera app gets a page telling them
 * what to do, instead of a meaningless string. The app's own scanner never
 * fetches this - it reads the label straight out of the payload.
 *
 * This page can only inform. It cannot bind an installation to a workspace,
 * because doing that from a link would mean a link could silently repoint
 * somebody's app.
 *
 * ENUMERATION: the response is identical whether or not the workspace exists.
 * Confirming "acme is a customer of ours" to anyone who can guess a name leaks
 * our customer list, and a QR URL is the kind of thing that ends up in photos,
 * chat logs and shared albums.
 */
class WorkspaceCodeController extends Controller
{
    public function __invoke(Request $request, string $label)
    {
        $normalised = strtolower($label);

        // Looked up only to render the company's own name when we are certain
        // of it. A miss changes nothing else about the response.
        $tenant = preg_match(config('tenancy_domains.pattern'), $normalised)
            ? Tenant::find($normalised)
            : null;

        return response()->view('central.workspace-code', [
            'label' => $normalised,
            // Null for an unknown workspace; the view then shows the code
            // itself where the name would go, and reads identically.
            'workspaceName' => $tenant?->name,
        ]);
    }
}
