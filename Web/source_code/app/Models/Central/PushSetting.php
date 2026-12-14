<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The platform's Firebase service account. CENTRAL, single row.
 *
 * See the migration for why this is one shared project rather than one per
 * tenant, and where the isolation guarantee actually lives.
 */
class PushSetting extends CentralModel
{
    protected $table = 'push_settings';

    protected $fillable = ['is_enabled', 'project_id', 'credentials', 'updated_by'];

    protected $casts = [
        'is_enabled' => 'boolean',
        'credentials' => 'encrypted:array',
    ];

    /** Never serialise the private key. */
    protected $hidden = ['credentials'];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'updated_by');
    }

    public static function current(): ?self
    {
        return static::query()->orderBy('id')->first();
    }

    public function projectId(): ?string
    {
        // Prefer the column; fall back to the value inside the JSON so an
        // operator who pastes the file and nothing else still gets a working
        // configuration.
        return $this->project_id ?: ($this->credentials['project_id'] ?? null);
    }

    public function clientEmail(): ?string
    {
        return $this->credentials['client_email'] ?? null;
    }

    public function privateKey(): ?string
    {
        $key = $this->credentials['private_key'] ?? null;

        /*
         * Newlines survive the round trip.
         *
         * A service-account JSON holds the PEM with literal \n sequences. Pasted
         * through a form they can arrive escaped, and openssl_pkey_get_private()
         * rejects a key whose line breaks are the two characters backslash-n -
         * with an error that says only "could not read key".
         */
        return is_string($key) ? str_replace('\\n', "\n", $key) : null;
    }

    /**
     * Usable means: switched on, and every field the OAuth2 exchange needs.
     */
    public function isUsable(): bool
    {
        return $this->is_enabled
            && filled($this->projectId())
            && filled($this->clientEmail())
            && filled($this->privateKey());
    }

    /** Safe summary for the console: identity, never the key. */
    public function summary(): array
    {
        return [
            'project_id' => $this->projectId(),
            'client_email' => $this->clientEmail(),
            'private_key_set' => filled($this->privateKey()),
            'usable' => $this->isUsable(),
        ];
    }
}
