<?php

namespace App\Http\Requests\Central;

use App\Models\Central\Plan;
use App\Models\Central\Tenant;
use App\Rules\AvailableSubdomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class TenantSignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * The subdomain is normalised BEFORE validation, not inside the rule.
     *
     * AvailableSubdomain deliberately rejects anything that is not already
     * lowercase, because the validated string is the one interpolated into
     * `CREATE DATABASE tenant_<id>` - a rule that silently lowercased its input
     * would approve a value the caller does not actually hold. Normalising here
     * keeps the UX forgiving while the rule stays strict.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('subdomain')) {
            $this->merge([
                'subdomain' => strtolower(trim((string) $this->input('subdomain'))),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],

            'subdomain' => [
                'required',
                new AvailableSubdomain,
                // Uniqueness is checked here rather than in the rule so the
                // rule stays usable with no central connection (tests, CLI).
                Rule::unique(Tenant::class, 'id')->where(fn ($q) => $q),
            ],

            'admin_name' => ['required', 'string', 'max:255'],

            // `email:rfc`, deliberately not `email:rfc,dns`. The dns validator
            // performs a live MX lookup inside the request, which adds network
            // latency to signup, fails closed during any DNS blip, and rejects
            // perfectly valid addresses on split-horizon or newly-delegated
            // domains. Deliverability is confirmed by the verification email,
            // which is the only real proof anyway.
            'admin_email' => ['required', 'email:rfc', 'max:255'],
            'admin_password' => ['required', 'confirmed', Password::defaults()->min(8)],

            'phone' => ['nullable', 'string', 'max:32'],
            'timezone' => ['nullable', 'timezone'],
            'currency' => ['nullable', 'string', 'size:3'],

            /*
             * Chosen on step 2 of signup. Validated against the plans that are
             * actually on sale, not just any row: a caller who posts the slug of
             * a retired or private plan must be rejected rather than quietly
             * subscribed to something that is not offered.
             *
             * Optional, because the API is still usable without it - signup then
             * falls back to config('billing.default_plan').
             */
            'plan' => [
                'nullable', 'string',
                Rule::exists(Plan::class, 'slug')
                    ->where('is_active', true)
                    ->where('is_public', true),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'subdomain.unique' => 'That workspace address is already taken.',
        ];
    }
}
