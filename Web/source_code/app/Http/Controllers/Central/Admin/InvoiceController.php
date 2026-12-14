<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\Invoice;
use App\Models\Central\Payment;
use App\Models\Central\Tenant;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Invoices, for platform operators.
 *
 * Reads the CENTRAL database only - Invoice and Payment both extend
 * CentralModel, which pins the `central` connection by name, so nothing here
 * can drift onto a tenant database and start rendering customer records.
 *
 * The rule that shapes this whole class: AN INVOICE IS NEVER DELETED. It is a
 * financial record, and the row is the evidence that a customer was billed a
 * particular amount on a particular day. There is deliberately no destroy()
 * method and no soft delete - the only way to retire an invoice is to void it,
 * which leaves the amounts intact and changes `status`. Money that has already
 * moved is undone by the gateway (a refund), never by editing history here.
 *
 * Both state changes write an audit entry with before/after amounts, because
 * "who wrote this invoice off, and when" is the first question asked in any
 * billing dispute.
 */
class InvoiceController extends Controller
{
    /**
     * Mirrors the `status` enum on the invoices table, for the filter dropdown.
     * The filter is not validated against it: an unknown value simply matches
     * no rows, and no status ever reaches a write from user input - the two
     * actions below set 'void' and 'paid' as literals.
     */
    private const STATUSES = ['draft', 'open', 'paid', 'void', 'uncollectible'];

    /** Statuses an invoice may be voided FROM. Notably absent: `paid`. */
    private const VOIDABLE = ['draft', 'open', 'uncollectible'];

    /**
     * Gateway name written on payments an operator recorded by hand.
     *
     * Deliberately namespaced rather than a bare 'manual'. This
     * one has to be unmistakable when someone later reconciles the payments
     * table against a real processor's settlement report: no processor ever
     * produced a row that says `operator-manual`.
     */
    private const MANUAL_GATEWAY = 'operator-manual';

    public function index(Request $request): View
    {
        $invoices = $this->filtered($request)
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        /*
         * Totals are grouped BY CURRENCY and never summed across currencies.
         * Tenants do not share one - a Saudi customer is billed in SAR and an
         * Egyptian one in EGP - so "total billed: 41,300" would be an addition
         * of unlike units and simply a wrong number. Every figure on this page
         * carries its own currency for that reason.
         *
         * The same filters are applied, so the totals describe exactly the set
         * the operator is looking at rather than the whole table.
         */
        $totals = $this->filtered($request)
            ->select('currency')
            ->selectRaw('count(*) as invoices')
            ->selectRaw('sum(total) as billed')
            ->selectRaw('sum(amount_paid) as collected')
            ->selectRaw("sum(case when status in ('draft', 'open') then total - amount_paid else 0 end) as outstanding")
            ->groupBy('currency')
            ->orderBy('currency')
            ->get();

        // Workspace names for the rows on this page only - one query, not one
        // per row. Invoice has no tenant relation to eager-load.
        $tenants = Tenant::whereIn('id', $invoices->pluck('tenant_id')->unique())
            ->pluck('name', 'id');

        return view('central.admin.invoices.index', [
            'invoices' => $invoices,
            'totals' => $totals,
            'tenants' => $tenants,
            'statuses' => self::STATUSES,
            // Only workspaces that actually have an invoice, so the filter is
            // not a list of every tenant on the platform.
            'tenantOptions' => Invoice::select('tenant_id')->distinct()
                ->orderBy('tenant_id')->pluck('tenant_id'),
        ]);
    }

    public function show(Invoice $invoice): View
    {
        return view('central.admin.invoices.show', [
            'invoice' => $invoice,
            'tenant' => Tenant::find($invoice->tenant_id),
            'subscription' => $invoice->subscription()->with('plan')->first(),
            'payments' => Payment::where('invoice_id', $invoice->id)
                ->orderByDesc('id')->get(),

            // The trail for this document specifically. Read-only: audit rows
            // are the tamper evidence, so there is no edit or delete control
            // for them anywhere in this console.
            'activity' => AuditLog::where('target_type', Invoice::class)
                ->where('target_id', (string) $invoice->id)
                ->latest('id')->limit(25)->get(),

            'voidable' => in_array($invoice->status, self::VOIDABLE, true)
                && (float) $invoice->amount_paid <= 0,
            'payable' => ! in_array($invoice->status, ['paid', 'void'], true),
            'manualGateway' => self::MANUAL_GATEWAY,
        ]);
    }

    /**
     * Void an invoice: it should never have been issued, or will never be
     * collected. Amounts, dates and line items are left exactly as they were -
     * only `status` moves - so the document still reconciles against whatever
     * was sent to the customer.
     */
    public function void(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        // A paid invoice is settled money. Voiding it would leave a payment
        // pointing at a document that claims it was never owed, and would hide
        // the refund that actually needs to happen at the gateway.
        if ($invoice->status === 'paid') {
            return back()->with('error', 'A paid invoice cannot be voided. Refund it through the gateway instead; the refund will be recorded against this invoice.');
        }

        if ($invoice->status === 'void') {
            return back()->with('error', 'This invoice is already void.');
        }

        // Whitelist rather than blacklist, checked on the server even though
        // the button is hidden: if the status enum grows later, a new state is
        // not voidable until somebody decides that it is.
        if (! in_array($invoice->status, self::VOIDABLE, true)) {
            return back()->with('error', "An invoice in state {$invoice->status} cannot be voided.");
        }

        // Part-paid is the same problem in miniature: money has arrived
        // against this document and has to be returned or reallocated before
        // the document can be written off.
        if ((float) $invoice->amount_paid > 0) {
            return back()->with('error', 'This invoice has payments recorded against it. Refund or reallocate them before voiding.');
        }

        $before = $invoice->status;

        // The status change and its audit row commit together. A write-off
        // that happened but left no trace is worse than one that failed and
        // has to be retried.
        DB::connection('central')->transaction(function () use ($invoice, $validated, $before) {
            // forceFill rather than mass assignment of request data: the only
            // attribute an operator may move on an issued invoice is its status.
            $invoice->forceFill(['status' => 'void'])->save();

            AuditLog::record('invoice.voided', [
                'tenant_id' => $invoice->tenant_id,
                'target_type' => Invoice::class,
                'target_id' => (string) $invoice->id,
                'description' => $validated['reason'],
                'before' => ['status' => $before],
                'after' => ['status' => 'void'],
            ]);
        });

        return back()->with('status', "Invoice {$invoice->number} voided. Amounts kept for the record; nothing was deleted.");
    }

    /**
     * Record that an operator settled this invoice outside the gateway - a
     * bank transfer, a cheque, cash at the office.
     *
     * This asserts a fact about money that already moved somewhere else. It
     * does not charge anyone and does not touch the subscription: restoring a
     * lapsed workspace stays an explicit, separately audited action on the
     * workspace page, so "the finance team found the transfer" and "give this
     * customer another 30 days" never happen as one implicit step.
     */
    public function markPaid(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'method' => ['required', Rule::in(['bank_transfer', 'cheque', 'cash', 'card_terminal', 'other'])],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        /*
         * Invoice, ledger row and audit entry commit as one. Half of this
         * landing - a paid invoice with no payment behind it, or a payment
         * nobody can attribute to an operator - is the failure mode that makes
         * a billing dispute unwinnable.
         *
         * The "already paid" guard lives INSIDE the transaction and re-reads the
         * row FOR UPDATE. Checking the route-bound model first was a
         * read-then-write: two operators (or one double-click) could both pass
         * the check and both write a Payment row, double-crediting the customer.
         * Nothing else catches it - gateway_payment_id is null for manual
         * settlements, and MySQL treats NULLs as distinct in the unique index.
         */
        $result = DB::connection('central')->transaction(function () use ($invoice, $validated) {
            $invoice = Invoice::whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($invoice->status === 'paid') {
                return 'This invoice is already marked paid.';
            }

            // A void invoice is a retracted document. Reviving it would
            // resurrect a bill the customer was told to ignore; issue a fresh
            // invoice instead.
            if ($invoice->status === 'void') {
                return 'A voided invoice cannot be marked paid. Issue a new invoice for the amount received.';
            }

            $before = ['status' => $invoice->status, 'amount_paid' => (string) $invoice->amount_paid];

            // Settle the remaining balance only, so an invoice that already had
            // a part payment does not get a second row for the full amount.
            $balance = round((float) $invoice->total - (float) $invoice->amount_paid, 2);

            $invoice->forceFill([
                'status' => 'paid',
                'amount_paid' => $invoice->total,
                'paid_at' => now(),
            ])->save();

            /*
             * The ledger row. It is written so that nobody can mistake it for a
             * gateway capture:
             *
             *  - `gateway` is MANUAL_GATEWAY, a value no processor emits;
             *  - `gateway_payment_id` stays null, because there is no remote
             *    payment to point at. MySQL treats NULLs as distinct in the
             *    unique (gateway, gateway_payment_id) index, so repeated
             *    manual settlements do not collide;
             *  - `meta` names the operator, so the row identifies its own
             *    origin even to someone reading the payments table alone.
             */
            Payment::create([
                'tenant_id' => $invoice->tenant_id,
                'invoice_id' => $invoice->id,
                'status' => 'succeeded',
                'amount' => max($balance, 0),
                'currency' => $invoice->currency,
                'gateway' => self::MANUAL_GATEWAY,
                'gateway_payment_id' => null,
                'method' => $validated['method'],
                'processed_at' => now(),
                'meta' => [
                    'recorded_by_operator' => auth('super_admin')->id(),
                    'reference' => $validated['reference'] ?? null,
                    'reason' => $validated['reason'],
                    'note' => 'Settled outside the payment gateway and entered by an operator.',
                ],
            ]);

            AuditLog::record('invoice.marked_paid', [
                'tenant_id' => $invoice->tenant_id,
                'target_type' => Invoice::class,
                'target_id' => (string) $invoice->id,
                'description' => $validated['reason'],
                'before' => $before,
                'after' => [
                    'status' => 'paid',
                    'amount_paid' => (string) $invoice->amount_paid,
                    'settled' => $balance,
                    'currency' => $invoice->currency,
                    'gateway' => self::MANUAL_GATEWAY,
                    'method' => $validated['method'],
                    'reference' => $validated['reference'] ?? null,
                ],
            ]);

            return [
                'number' => $invoice->number,
                'settled' => max($balance, 0),
                'currency' => $invoice->currency,
            ];
        });

        // A string back from the transaction means it declined; an array means
        // it settled.
        if (is_string($result)) {
            return back()->with('error', $result);
        }

        return back()->with('status', "Invoice {$result['number']} marked paid out of band. A payment of "
            .number_format($result['settled'], 2)." {$result['currency']} was recorded as "
            .self::MANUAL_GATEWAY.', not as a gateway capture.');
    }

    /**
     * The filtered invoice query, rebuilt per call.
     *
     * Returned fresh rather than cloned so the paginator and the currency
     * totals cannot accidentally share accumulated state - they run the same
     * filters over the same rows, which is the point.
     */
    private function filtered(Request $request): Builder
    {
        return Invoice::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('tenant_id'), fn ($q) => $q->where('tenant_id', $request->string('tenant_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                // Invoice number only. Deliberately not a free-text search over
                // billing_details, which holds a snapshot of customer contact
                // details.
                $q->where('number', 'like', '%'.$request->string('q').'%');
            });
    }
}
