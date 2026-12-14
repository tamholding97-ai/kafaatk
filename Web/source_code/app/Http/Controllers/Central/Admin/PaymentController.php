<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\Payment;
use App\Models\Central\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\Rule;

/**
 * The payment ledger. CENTRAL only, and deliberately READ ONLY.
 *
 * There is no create, no edit, no delete and no void on this screen, and that
 * is the point rather than an omission. A payment row is the platform's record
 * that money did or did not move at a gateway; the authoritative copy lives at
 * the provider, and this table exists to be reconciled against it. A ledger an
 * operator can edit reconciles with nothing and is worthless as evidence in a
 * chargeback or a tax audit.
 *
 * Corrections therefore have to happen where the money is - a refund or a void
 * at the gateway, which arrives back here as its own webhook and its own row.
 * The history of what we believed, and when, stays intact.
 *
 * Because nothing here changes state, nothing here writes an audit entry: the
 * audit log records operator ACTIONS, and reading a list is not one.
 */
class PaymentController extends Controller
{
    /** Mirrors the `status` enum on the payments table. */
    private const STATUSES = ['pending', 'succeeded', 'failed', 'refunded'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'gateway' => ['nullable', 'string', 'max:64'],
            'currency' => ['nullable', 'string', 'size:3', 'alpha'],
            'tenant' => ['nullable', 'string', 'max:64'],
        ]);

        $query = Payment::query()
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['gateway'] ?? null, fn ($q, $v) => $q->where('gateway', $v))
            ->when($filters['currency'] ?? null, fn ($q, $v) => $q->where('currency', strtoupper($v)))
            // Substring match on the workspace address: tenant ids are readable
            // subdomain labels, so an operator working from a support ticket can
            // type the part they were given rather than the whole thing.
            ->when($filters['tenant'] ?? null, fn ($q, $v) => $q->where('tenant_id', 'like', '%'.$v.'%'));

        $payments = (clone $query)->orderByDesc('id')->paginate(25)->withQueryString();

        return view('central.admin.payments.index', [
            'payments' => $payments,
            'totals' => $this->totalsByCurrency(clone $query),
            'byStatus' => (clone $query)
                ->select('status', DB::raw('count(*) as total'))
                ->groupBy('status')->pluck('total', 'status'),

            // Company names for the rows on this page only - one query for the
            // page instead of one per row.
            'tenantNames' => Tenant::whereIn('id', $payments->pluck('tenant_id')->filter()->unique())
                ->pluck('name', 'id'),

            'statuses' => self::STATUSES,
            'gateways' => Payment::query()->select('gateway')->distinct()->orderBy('gateway')->pluck('gateway'),
            'currencies' => Payment::query()->select('currency')->distinct()->orderBy('currency')->pluck('currency'),

            /*
             * The invoice screen belongs to a different module. Checking for the
             * route rather than assuming it means a build without that module
             * shows a plain invoice number instead of throwing a RouteNotFound
             * and taking the whole ledger down.
             */
            'hasInvoiceRoute' => Route::has('central.admin.invoices.show'),
        ]);
    }

    /**
     * Money totals for the current filter, split by currency and by status.
     *
     * Never summed across currencies. Tenants bill in their own currency, so a
     * single "total collected" figure would be an addition of SAR to USD - a
     * number that looks authoritative and means nothing.
     */
    private function totalsByCurrency(Builder $query): Collection
    {
        return $query
            ->select('currency', 'status', DB::raw('count(*) as payments'), DB::raw('sum(amount) as amount'))
            ->groupBy('currency', 'status')
            ->orderBy('currency')
            ->get()
            ->groupBy('currency')
            ->map(fn ($rows, $currency) => [
                'currency' => $currency,
                'payments' => (int) $rows->sum('payments'),
                'collected' => (float) $rows->where('status', 'succeeded')->sum('amount'),
                'refunded' => (float) $rows->where('status', 'refunded')->sum('amount'),
                'failed' => (float) $rows->where('status', 'failed')->sum('amount'),
                'pending' => (float) $rows->where('status', 'pending')->sum('amount'),
            ])
            ->values();
    }
}
