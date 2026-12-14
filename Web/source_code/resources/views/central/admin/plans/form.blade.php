@extends('central.layout')

@section('title', $plan->exists ? 'Edit '.$plan->name : 'New plan')
@section('subtitle', $plan->exists
    ? 'Changes apply to new subscriptions. Nobody already subscribed is re-priced.'
    : 'A plan is only sellable once it is active; make it public to list it on the pricing page.')
@section('breadcrumb', 'Billing / Plans / '.($plan->exists ? 'Edit' : 'New'))

@section('content')

    <p><a href="{{ route('central.admin.plans.index') }}" class="muted">&larr; All plans</a></p>

    @php
        /*
         * features is stored as a flat list of keys, but a row could predate
         * that and hold a {key: bool} map. Both are read here so an operator
         * never sees an existing plan's features silently blank out; the form
         * writes back the list shape either way.
         */
        $featureLines = collect($plan->features ?? [])
            ->map(fn ($value, $key) => is_int($key) ? $value : ($value ? $key : null))
            ->filter()
            ->implode("\n");
    @endphp

    @if ($plan->exists && $liveCount > 0)
        <div class="note warn">
            <strong>{{ number_format($liveCount) }} live subscription(s)</strong> are on this plan.
            Editing the price or the limits here changes what <em>new</em> subscribers get; it does not
            re-price or re-bill anyone already on it, and it does not refund anything.
            Tightening a limit does apply to them at their next create attempt.
        </div>
    @endif

    <form method="POST"
          action="{{ $plan->exists ? route('central.admin.plans.update', $plan) : route('central.admin.plans.store') }}">
        @csrf
        @if ($plan->exists)
            @method('PUT')
        @endif

        <div class="card">
            <h2>Identity</h2>

            <div class="fgrid">
                <div class="fg">
                    <label for="name">Name <span class="hint">shown to customers</span></label>
                    <input type="text" name="name" id="name" required maxlength="255"
                           value="{{ old('name', $plan->name) }}" placeholder="e.g. Business">
                </div>

                @if ($plan->exists)
                    {{--
                        Deliberately not an input, disabled or otherwise: nothing named
                        `slug` is posted, and update() would ignore it if it were.
                    --}}
                    <div class="fg">
                        <label>Address <span class="hint">permanent</span></label>
                        <p style="margin:0 0 6px"><code>{{ $plan->slug }}</code></p>
                        <p class="muted" style="margin:0">
                            Fixed for the life of the plan. <code>config('billing.default_plan')</code>
                            and the public signup form both address plans by this value rather than by id,
                            so changing it would not fail loudly &mdash; signup would just stop finding the
                            plan and start creating workspaces with no subscription.
                        </p>
                    </div>
                @else
                    <div class="fg">
                        <label for="slug">Address <span class="hint">lowercase, hyphens, permanent</span></label>
                        <input type="text" name="slug" id="slug" required maxlength="64"
                               value="{{ old('slug', $plan->slug) }}" placeholder="e.g. business">
                        <p class="muted" style="margin:6px 0 0">
                            Choose carefully: this cannot be changed later. It is what
                            <code>BILLING_DEFAULT_PLAN</code> and the signup form post.
                        </p>
                    </div>
                @endif
            </div>

            <div class="fg">
                <label for="description">Description <span class="hint">one line, shown on the pricing page</span></label>
                <textarea name="description" id="description" rows="2" maxlength="1000"
                          placeholder="For companies running multiple branches and shifts.">{{ old('description', $plan->description) }}</textarea>
            </div>
        </div>

        <div class="card">
            <h2>Pricing</h2>

            <div class="fgrid">
                <div class="fg">
                    <label for="price">Price</label>
                    <input type="number" name="price" id="price" required step="0.01" min="0"
                           value="{{ old('price', $plan->price) }}">
                </div>

                <div class="fg">
                    <label for="currency">Currency <span class="hint">3-letter code</span></label>
                    <input type="text" name="currency" id="currency" required maxlength="3" size="3"
                           value="{{ old('currency', $plan->currency) }}" placeholder="SAR">
                </div>

                <div class="fg">
                    <label for="interval">Billing interval</label>
                    <select name="interval" id="interval" required>
                        @foreach (['monthly' => 'Monthly', 'yearly' => 'Yearly'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('interval', $plan->interval) === $value)>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="fg">
                    <label for="trial_days">Trial days <span class="hint">0 for none</span></label>
                    <input type="number" name="trial_days" id="trial_days" required min="0" max="365"
                           value="{{ old('trial_days', $plan->trial_days) }}">
                </div>
            </div>

            <p class="muted" style="margin:0">
                Currency is per-plan on purpose &mdash; tenants do not share one, and revenue is
                never summed across currencies anywhere in this console.
            </p>
        </div>

        <div class="card">
            <h2>Limits</h2>

            <div class="note">
                <strong>Leave a field blank for unlimited.</strong> Blank and zero are not the same
                thing: blank means the limit is never checked, whereas a limit of zero would be a plan
                whose workspace cannot even be provisioned, because provisioning creates the first
                admin user. These limits are enforced server-side at the point of creation, not in
                the customer's UI.
            </div>

            <div class="fgrid">
                <div class="fg">
                    <label for="max_employees">Max employees <span class="hint">blank = unlimited</span></label>
                    <input type="number" name="max_employees" id="max_employees" min="1"
                           value="{{ old('max_employees', $plan->max_employees) }}" placeholder="Unlimited">
                </div>

                <div class="fg">
                    <label for="max_branches">Max branches <span class="hint">blank = unlimited</span></label>
                    <input type="number" name="max_branches" id="max_branches" min="1"
                           value="{{ old('max_branches', $plan->max_branches) }}" placeholder="Unlimited">
                </div>

                <div class="fg">
                    <label for="max_storage_mb">Max storage (MB) <span class="hint">blank = unlimited</span></label>
                    <input type="number" name="max_storage_mb" id="max_storage_mb" min="1"
                           value="{{ old('max_storage_mb', $plan->max_storage_mb) }}" placeholder="Unlimited">
                </div>
            </div>
        </div>

        <div class="card">
            <h2>Features</h2>

            <div class="fg">
                <label for="features">Feature keys <span class="hint">one per line</span></label>
                <textarea name="features" id="features" rows="7"
                          placeholder="attendance&#10;leave&#10;payroll&#10;mobile_app">{{ old('features', $featureLines) }}</textarea>
                <p class="muted" style="margin:6px 0 0">
                    These are code keys, not marketing copy &mdash; they are what
                    <code>PlanLimitEnforcer</code> checks when a tenant uses a gated feature.
                    Text is normalised to lowercase with underscores, so &ldquo;Mobile app&rdquo;
                    becomes <code>mobile_app</code>. Existing keys in use:
                    <code>attendance</code>, <code>leave</code>, <code>payroll</code>,
                    <code>mobile_app</code>, <code>reports</code>, <code>documents</code>,
                    <code>performance</code>, <code>priority_support</code>.
                </p>
            </div>
        </div>

        <div class="card">
            <h2>Availability</h2>

            <div class="fgrid">
                <div class="fg">
                    {{--
                        Hidden 0 before each checkbox so the field is always posted.
                        Without it an unchecked box submits nothing, old() falls back to
                        the model's value, and a box the operator just cleared would come
                        back ticked after a validation failure.
                    --}}
                    <input type="hidden" name="is_active" value="0">
                    <label for="is_active">
                        <input type="checkbox" name="is_active" id="is_active" value="1"
                               @checked((bool) old('is_active', $plan->is_active))>
                        Active
                    </label>
                    <p class="muted" style="margin:6px 0 0">
                        Inactive plans cannot be chosen at signup or assigned to a workspace.
                        Existing subscribers keep the plan and keep being billed.
                    </p>
                </div>

                <div class="fg">
                    <input type="hidden" name="is_public" value="0">
                    <label for="is_public">
                        <input type="checkbox" name="is_public" id="is_public" value="1"
                               @checked((bool) old('is_public', $plan->is_public))>
                        Listed publicly
                    </label>
                    <p class="muted" style="margin:6px 0 0">
                        Shown on the pricing page and selectable at self-service signup. Untick for a
                        negotiated or legacy plan that only an operator should be able to assign.
                    </p>
                </div>

                <div class="fg">
                    <label for="sort_order">Sort order <span class="hint">low first</span></label>
                    <input type="number" name="sort_order" id="sort_order" required min="0" max="65535"
                           value="{{ old('sort_order', $plan->sort_order) }}">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="row">
                <div class="tight">
                    <button type="submit">{{ $plan->exists ? 'Save plan' : 'Create plan' }}</button>
                </div>
                <div class="tight">
                    <a href="{{ route('central.admin.plans.index') }}" class="btn ghost">Cancel</a>
                </div>
                @if ($plan->exists && $plan->slug === $defaultSlug)
                    <div class="muted">
                        This is the default signup plan (<code>{{ $defaultSlug }}</code>).
                    </div>
                @endif
            </div>
        </div>
    </form>

@endsection
