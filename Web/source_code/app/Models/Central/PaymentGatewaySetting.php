<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A payment provider's credentials, held in the central database.
 *
 * `credentials` carries both credential sets at once:
 *
 *   ['test' => ['publishable_key' => ..., 'secret_key' => ..., 'webhook_secret' => ...],
 *    'live' => [ ... ]]
 *
 * Both are kept so an operator can move between test and live by flipping
 * `mode`, without re-typing keys - and so a mis-flip cannot silently take a real
 * payment with test keys, because the sets never overlap.
 *
 * The cast is `encrypted:array`: this is the first encrypted-at-rest column in
 * the application. A secret key here can move money, so it must not be readable
 * from a database dump or a backup. `$hidden` keeps it out of any accidental
 * toArray()/toJson() - an operator screen, a log line, an API response.
 */
class PaymentGatewaySetting extends CentralModel
{
    public const MODE_TEST = 'test';

    public const MODE_LIVE = 'live';

    protected $fillable = [
        'gateway', 'is_enabled', 'mode', 'credentials', 'updated_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'credentials' => 'encrypted:array',
    ];

    protected $hidden = [
        'credentials',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'updated_by');
    }

    /**
     * The credential set for the mode currently selected.
     *
     * Never falls back to the other mode. Silently using live keys because test
     * ones are missing is how a test run charges a real card.
     */
    public function activeCredentials(): array
    {
        return ($this->credentials[$this->mode] ?? []) + [
            'publishable_key' => null,
            'secret_key' => null,
            'webhook_secret' => null,
        ];
    }

    public function secretKey(): ?string
    {
        return $this->activeCredentials()['secret_key'] ?: null;
    }

    public function publishableKey(): ?string
    {
        return $this->activeCredentials()['publishable_key'] ?: null;
    }

    public function webhookSecret(): ?string
    {
        return $this->activeCredentials()['webhook_secret'] ?: null;
    }

    /**
     * Usable means: switched on, and the two keys that are required to both
     * take a payment and trust the resulting webhook are present.
     *
     * The webhook secret is treated as mandatory rather than optional. Without
     * it every delivery fails verification and is rejected - the customer is
     * charged and the subscription never activates, which is the worst possible
     * half-working state.
     */
    public function isUsable(): bool
    {
        return $this->is_enabled
            && filled($this->secretKey())
            && filled($this->webhookSecret());
    }

    /**
     * A key rendered for display: last four characters only.
     *
     * Enough for an operator to confirm which key is loaded, useless to anyone
     * who reads it over a shoulder or out of a screenshot.
     */
    public function masked(string $which, ?string $mode = null): ?string
    {
        $value = $this->credentials[$mode ?? $this->mode][$which] ?? null;

        if (! filled($value)) {
            return null;
        }

        return str_repeat('•', 8).substr($value, -4);
    }

    /**
     * Which credential fields are set, without revealing any of them. Drives
     * the "configured / not configured" indicators on the settings screen.
     */
    public function configuredFields(?string $mode = null): array
    {
        $set = $this->credentials[$mode ?? $this->mode] ?? [];

        return [
            'publishable_key' => filled($set['publishable_key'] ?? null),
            'secret_key' => filled($set['secret_key'] ?? null),
            'webhook_secret' => filled($set['webhook_secret'] ?? null),
        ];
    }

    /**
     * Merge new credentials into one mode, leaving blanks untouched.
     *
     * A secret field the operator did not retype posts an empty string, and
     * writing that would wipe a working key. Only filled values overwrite.
     */
    public function mergeCredentials(string $mode, array $incoming): void
    {
        $all = $this->credentials ?? [];
        $set = $all[$mode] ?? [];

        foreach ($incoming as $key => $value) {
            if (filled($value)) {
                $set[$key] = $value;
            }
        }

        $all[$mode] = $set;
        $this->credentials = $all;
    }
}
