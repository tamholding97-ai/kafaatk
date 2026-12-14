<?php

namespace App\Http\Controllers\Central\Admin;

use App\Http\Controllers\Controller;
use App\Models\Central\AuditLog;
use App\Models\Central\Plan;
use App\Models\Central\Subscription;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The plan catalogue - the platform's price list.
 *
 * CENTRAL database only. A plan is a commercial artefact of the platform, not
 * of any tenant: nothing here reads or renders a customer's employees,
 * attendance or payroll. Plan extends CentralModel, so every query below is
 * pinned to the `central` connection even when tenancy has swapped the default
 * connection to a customer database mid-request.
 *
 * Three rules shape this controller, and all three exist because a plan row is
 * referenced by live money:
 *
 * 1. THE SLUG IS IMMUTABLE. `config('billing.default_plan')` and the public
 *    signup form both address a plan by slug, never by id. Renaming a slug
 *    would not fail loudly - signup would simply stop finding the plan and
 *    start creating tenants with no subscription at all (see
 *    TenantSignupController::startTrial). So the slug is settable once, at
 *    creation, and update() never reads it from the request.
 *
 * 2. A PLAN WITH SUBSCRIBERS IS NOT DELETABLE. subscriptions.plan_id is a real
 *    foreign key with the default restrict behaviour, so the delete would
 *    either throw or - worse, had the constraint been laxer - orphan paying
 *    customers. destroy() refuses with the count, and points at deactivation,
 *    which is the reversible action that actually achieves "retire this plan".
 *
 * 3. EVERY WRITE IS AUDITED. Prices are the one thing a customer will dispute,
 *    so each change records who made it and what the value was before.
 *    Audit entries here carry no tenant_id: the catalogue is platform-level and
 *    attributing a price change to one tenant would be misleading.
 *
 * Access control is the EnsureSuperAdmin middleware on the route group; there
 * is deliberately none in here.
 */
class PlanController extends Controller
{
    /** Statuses that mean a subscription is still commercially live. */
    private const LIVE_STATUSES = [
        Subscription::STATUS_TRIALING,
        Subscription::STATUS_ACTIVE,
        Subscription::STATUS_PAST_DUE,
    ];

    public function index(Request $request): View
    {
        $plans = Plan::query()
            /*
             * subscriptions_count is the delete gate, so it is loaded for every
             * row rather than checked only when someone clicks Delete: an
             * operator should see that a plan is in use before they reach for
             * the button. The second count is the subset that is still live,
             * which is what "how many customers would this affect" means.
             */
            ->withCount([
                'subscriptions',
                'subscriptions as live_subscriptions_count' => fn ($q) => $q->whereIn('status', self::LIVE_STATUSES),
            ])
            ->when($request->filled('active'),
                fn ($q) => $q->where('is_active', $request->input('active') === 'yes'))
            ->when($request->filled('public'),
                fn ($q) => $q->where('is_public', $request->input('public') === 'yes'))
            ->orderBy('sort_order')
            ->orderBy('price')
            ->orderBy('id')
            ->paginate(25)
            ->withQueryString();

        return view('central.admin.plans.index', [
            'plans' => $plans,

            // Deliberately unfiltered: the tiles describe the catalogue, not
            // the current filter, so they stay a fixed reference point.
            'total' => Plan::count(),
            'activeCount' => Plan::where('is_active', true)->count(),
            'publicCount' => Plan::where('is_active', true)->where('is_public', true)->count(),

            // Surfaced because this one slug is load-bearing for signup and is
            // otherwise invisible - see destroy() and toggle().
            'defaultSlug' => config('billing.default_plan'),
        ]);
    }

    public function create(): View
    {
        return view('central.admin.plans.form', [
            // An unsaved model so the shared form can read $plan->... for both
            // modes and branch on $plan->exists.
            'plan' => new Plan([
                'currency' => config('billing.default_currency', 'SAR'),
                'interval' => 'monthly',
                'price' => 0,
                'trial_days' => 14,
                'is_active' => true,
                'is_public' => true,
                // Land new plans after the existing ones rather than tied at 0,
                // where the display order would then be decided by price.
                'sort_order' => min(65535, ((int) Plan::max('sort_order')) + 10),
            ]),
            'liveCount' => 0,
            'defaultSlug' => config('billing.default_plan'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(creating: true), $this->messages());

        $plan = Plan::create($this->attributes($request, $data) + [
            // The one and only place a slug is written.
            'slug' => $data['slug'],
        ]);

        AuditLog::record('plan.created', [
            'target_type' => Plan::class,
            'target_id' => (string) $plan->id,
            'after' => $this->snapshot($plan),
            'description' => "Created plan {$plan->name} ({$plan->slug})",
        ]);

        return redirect()->route('central.admin.plans.index')
            ->with('status', "Plan {$plan->name} created. Its address is {$plan->slug} and cannot be changed.");
    }

    public function edit(Plan $plan): View
    {
        return view('central.admin.plans.form', [
            'plan' => $plan,
            'liveCount' => $plan->subscriptions()->whereIn('status', self::LIVE_STATUSES)->count(),
            'defaultSlug' => config('billing.default_plan'),
        ]);
    }

    public function update(Request $request, Plan $plan): RedirectResponse
    {
        $data = $request->validate($this->rules(creating: false), $this->messages());

        $before = $this->snapshot($plan);

        /*
         * attributes() never contains a slug, so a `slug` field posted by hand
         * is ignored rather than merely hidden by the form. Rule 1 in the class
         * docblock has to hold against a crafted request, not only against the
         * UI.
         */
        $plan->fill($this->attributes($request, $data))->save();

        AuditLog::record('plan.updated', [
            'target_type' => Plan::class,
            'target_id' => (string) $plan->id,
            'before' => $before,
            'after' => $this->snapshot($plan),
            'description' => "Updated plan {$plan->name} ({$plan->slug})",
        ]);

        /*
         * Existing subscriptions keep billing at whatever the gateway already
         * agreed; nothing here reprices a live customer, and saying so stops an
         * operator assuming a price edit refunds or re-charges anyone.
         */
        return redirect()->route('central.admin.plans.index')
            ->with('status', "Plan {$plan->name} saved. Existing subscribers are not re-priced; changes apply to new subscriptions.");
    }

    /**
     * Activate or deactivate. This is the intended way to retire a plan.
     */
    public function toggle(Plan $plan): RedirectResponse
    {
        $before = $plan->is_active;
        $plan->forceFill(['is_active' => ! $before])->save();

        AuditLog::record($plan->is_active ? 'plan.activated' : 'plan.deactivated', [
            'target_type' => Plan::class,
            'target_id' => (string) $plan->id,
            'before' => ['is_active' => $before],
            'after' => ['is_active' => $plan->is_active],
            'description' => ($plan->is_active ? 'Activated' : 'Deactivated')." plan {$plan->name} ({$plan->slug})",
        ]);

        if ($plan->is_active) {
            return back()->with('status', "{$plan->name} is active and can be sold again.");
        }

        $message = "{$plan->name} is deactivated. It disappears from signup, and existing subscribers keep it and keep being billed.";

        /*
         * Not a refusal: deactivating the default plan is a legitimate step
         * when replacing it. But signup falls back to this slug and will start
         * creating tenants with no subscription until config is repointed, so
         * the operator is told rather than left to find out from the logs.
         */
        if ($plan->slug === config('billing.default_plan')) {
            $message .= ' Warning: this is the default signup plan, so new signups will now be created without a subscription until BILLING_DEFAULT_PLAN is repointed.';
        }

        return back()->with('status', $message);
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        /*
         * Counted on every status, not just the live ones: a cancelled or
         * expired subscription is still a row holding this plan_id, still a
         * historical record of what the customer bought, and still enough to
         * make the foreign key reject the delete.
         */
        $used = $plan->subscriptions()->count();

        if ($used > 0) {
            $live = $plan->subscriptions()->whereIn('status', self::LIVE_STATUSES)->count();

            return back()->with('error', sprintf(
                '%s cannot be deleted: %d subscription(s) reference it%s. Deleting it would break the billing history of real customers. Deactivate it instead - it then disappears from signup while existing subscribers keep working.',
                $plan->name,
                $used,
                $live > 0 ? " ({$live} still live)" : ' (all ended, but the records remain)',
            ));
        }

        // No subscriber has ever used it, but signup still points at this slug;
        // deleting it would silently start producing subscription-less tenants.
        if ($plan->slug === config('billing.default_plan')) {
            return back()->with('error', "{$plan->name} is the default signup plan (billing.default_plan = {$plan->slug}). Point BILLING_DEFAULT_PLAN at another plan before deleting this one.");
        }

        $before = $this->snapshot($plan);
        $plan->delete();

        AuditLog::record('plan.deleted', [
            'target_type' => Plan::class,
            'target_id' => (string) $plan->id,
            'before' => $before,
            'description' => "Deleted unused plan {$before['name']} ({$before['slug']})",
        ]);

        return redirect()->route('central.admin.plans.index')
            ->with('status', "Plan {$before['name']} deleted. It had no subscriptions.");
    }

    // ------------------------------------------------------------------
    // Validation and mapping
    // ------------------------------------------------------------------

    /**
     * @return array<string,array<int,mixed>>
     */
    private function rules(bool $creating): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],

            // decimal(12,2) in the schema; the bound is the column's, not a
            // commercial judgement.
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'currency' => ['required', 'string', 'size:3', 'alpha'],

            // An ENUM column: anything else is a database error rather than a
            // validation failure, so the allowed set is pinned here.
            'interval' => ['required', Rule::in(['monthly', 'yearly'])],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],

            /*
             * Blank means UNLIMITED, which is why these are nullable rather
             * than defaulted to 0 - PlanLimitEnforcer treats null as "no limit"
             * and 0 as "nothing may be created". min:1 exists for the same
             * reason: a limit of 0 would produce a plan whose tenant cannot
             * even be provisioned, since provisioning creates the first admin
             * user.
             */
            'max_employees' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'max_branches' => ['nullable', 'integer', 'min:1', 'max:4294967295'],
            'max_storage_mb' => ['nullable', 'integer', 'min:1', 'max:4294967295'],

            'features' => ['nullable', 'string', 'max:2000'],

            'is_active' => ['required', 'boolean'],
            'is_public' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
        ];

        if ($creating) {
            $rules['slug'] = [
                'required', 'string', 'max:64',
                // URL-safe and stable: this value ends up in config and in a
                // posted form field, so no spaces, case or punctuation.
                'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/',
                /*
                 * The connection is named explicitly. Under database-per-tenant
                 * the default connection can be a customer's database, and an
                 * unqualified unique rule would then check for the slug in
                 * entirely the wrong place and pass.
                 */
                Rule::unique('central.plans', 'slug'),
            ];
        }

        return $rules;
    }

    /**
     * @return array<string,string>
     */
    private function messages(): array
    {
        return [
            'slug.regex' => 'The address may contain lowercase letters, numbers and single hyphens only - for example "team-pro".',
            'slug.unique' => 'Another plan already uses that address.',
        ];
    }

    /**
     * Request to column values. Never includes `slug`.
     *
     * @param  array<string,mixed>  $data
     * @return array<string,mixed>
     */
    private function attributes(Request $request, array $data): array
    {
        return [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'currency' => strtoupper($data['currency']),
            'interval' => $data['interval'],
            'trial_days' => (int) $data['trial_days'],

            // Empty string from an untouched form field is normalised back to
            // null - "unlimited" - rather than being cast to 0.
            'max_employees' => $this->nullableLimit($data['max_employees'] ?? null),
            'max_branches' => $this->nullableLimit($data['max_branches'] ?? null),
            'max_storage_mb' => $this->nullableLimit($data['max_storage_mb'] ?? null),

            'features' => $this->parseFeatures($data['features'] ?? null),

            'is_active' => $request->boolean('is_active'),
            'is_public' => $request->boolean('is_public'),
            'sort_order' => (int) $data['sort_order'],
        ];
    }

    private function nullableLimit(mixed $value): ?int
    {
        return ($value === null || $value === '') ? null : (int) $value;
    }

    /**
     * Free text (one key per line, or comma separated) to the stored shape.
     *
     * Stored as a flat list of keys - ["attendance","payroll"] - because that
     * is what CentralSeedPlans writes and therefore the only shape already in
     * the table. Keys are slugged to underscores so an operator typing
     * "Mobile app" produces the same key the code checks for.
     *
     * @return array<int,string>
     */
    private function parseFeatures(?string $raw): array
    {
        return collect(preg_split('/[\r\n,]+/', (string) $raw) ?: [])
            ->map(fn (string $line) => Str::slug(trim($line), '_'))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The commercially meaningful state of a plan, for the audit diff.
     *
     * Built by hand rather than from getAttributes() so that a future column
     * cannot quietly widen what gets written into the tamper-evidence trail.
     * price is stringified because the decimal cast already returns a string
     * and a mixed type would make diffs between entries unreliable.
     *
     * @return array<string,mixed>
     */
    private function snapshot(Plan $plan): array
    {
        return [
            'name' => $plan->name,
            'slug' => $plan->slug,
            'description' => $plan->description,
            'price' => (string) $plan->price,
            'currency' => $plan->currency,
            'interval' => $plan->interval,
            'trial_days' => $plan->trial_days,
            'max_employees' => $plan->max_employees,
            'max_branches' => $plan->max_branches,
            'max_storage_mb' => $plan->max_storage_mb,
            'features' => $plan->features,
            'is_active' => $plan->is_active,
            'is_public' => $plan->is_public,
            'sort_order' => $plan->sort_order,
        ];
    }
}
