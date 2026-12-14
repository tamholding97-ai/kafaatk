<?php

namespace App\Http\Controllers;

use App\Models\Central\Tenant;
use Illuminate\Http\Response;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

/**
 * The company QR code an employee scans to connect the mobile app. TENANT-facing.
 *
 * One published app build serves every workspace, so it has to be told which one
 * it belongs to before it can talk to anything. That is what this code carries.
 *
 * WHAT THE QR CONTAINS, AND WHY IT IS ONLY THAT
 *
 * The payload is `https://<root>/w/<label>` - the workspace's subdomain label,
 * wrapped in a URL so that scanning it with the phone's own camera lands
 * somewhere that explains itself instead of showing raw text.
 *
 * The app takes ONLY the label out of it. The host is discarded and rebuilt
 * against a root domain pinned in the binary (AppConstants.rootDomain), so a
 * forged or edited QR cannot point the app - or the employee's password - at a
 * server we do not control. That is the whole security argument for not putting
 * a full API URL in the code, and it is why this controller must never start
 * emitting one.
 *
 * The label is not a secret: it is already in the address bar of every page the
 * workspace uses. This screen is gated because it belongs in Settings, not
 * because the content is sensitive.
 */
class CompanyQrController extends Controller
{
    /** Rendered size, in pixels, of the QR on screen and in the downloaded file. */
    private const SIZE = 420;

    public function index()
    {
        $tenant = $this->tenantOrFail();

        return view('company-qr.index', [
            'tenant' => $tenant,
            'label' => $tenant->id,
            'payload' => $this->payloadFor($tenant),
            'svg' => $this->svgFor($tenant),
            'appHost' => $tenant->primaryDomain(),
        ]);
    }

    /**
     * The same code as a standalone page, sized for paper.
     *
     * A separate view rather than a print stylesheet on the settings page: HR
     * pins this to a wall or hands it to a new starter, and it should carry the
     * company name and the joining instructions with nothing else on the sheet.
     */
    public function print()
    {
        $tenant = $this->tenantOrFail();

        return view('company-qr.print', [
            'tenant' => $tenant,
            'label' => $tenant->id,
            'payload' => $this->payloadFor($tenant),
            'svg' => $this->svgFor($tenant, 640),
        ]);
    }

    /**
     * Download the code as an SVG.
     *
     * SVG rather than PNG because imagick is not installed in the runtime image
     * (the PNG backend needs it), and because a vector prints sharply at poster
     * size - which is exactly what a wall-mounted joining code is.
     */
    public function download(): Response
    {
        $tenant = $this->tenantOrFail();

        return response($this->svgFor($tenant, 1024), 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="'.$tenant->id.'-workspace-qr.svg"',
        ]);
    }

    private function payloadFor(Tenant $tenant): string
    {
        return 'https://'.config('tenancy_domains.root').'/w/'.$tenant->id;
    }

    private function svgFor(Tenant $tenant, ?int $size = null): string
    {
        return (string) QrCode::format('svg')
            // 'M' tolerates roughly 15% damage - enough for a printed sheet that
            // gets scuffed, without the density that 'H' adds on a small code.
            ->errorCorrection('M')
            ->size($size ?? self::SIZE)
            ->margin(1)
            ->generate($this->payloadFor($tenant));
    }

    /**
     * The workspace serving this request.
     *
     * Resolved from tenant(), never from input, so there is no parameter to
     * tamper with that could render another company's joining code.
     */
    private function tenantOrFail(): Tenant
    {
        $tenant = tenant();

        abort_unless($tenant instanceof Tenant, 404);

        return $tenant;
    }
}
