<?php

namespace App\Models\Central;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Kafaat's own outbound mail account. CENTRAL, single row.
 *
 * Serves two callers:
 *
 *  - Platform mail (signup, invoices, receipts, dunning), which runs outside any
 *    tenant context and so has no tenant `settings` table to read from.
 *  - The fallback for a workspace with no SMTP of its own. Tenant has SMTP ->
 *    send as the tenant. Tenant has none -> send over this account.
 *
 * The SMTP password is cast `encrypted:array` alongside the rest of the
 * connection details. The tenant-side equivalents are stored in plaintext by the
 * vendor's product; that is a precedent to move away from rather than match.
 *
 * The envelope identity (from_address / from_name) is deliberately OUTSIDE the
 * encrypted blob - it is not a secret, it is shown in the console, and it is what
 * receiving servers align SPF and DKIM against.
 */
class PlatformMailSetting extends CentralModel
{
    protected $table = 'platform_mail_settings';

    protected $fillable = [
        'is_enabled', 'credentials', 'from_address', 'from_name', 'updated_by',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'credentials' => 'encrypted:array',
    ];

    /**
     * Never serialise the credentials. An accidental ->toJson() on a settings
     * row in a log line or an API response would put the SMTP password in
     * plaintext somewhere it is never coming back out of.
     */
    protected $hidden = [
        'credentials',
    ];

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(SuperAdmin::class, 'updated_by');
    }

    /**
     * The single settings row, or null when the platform has never configured
     * mail. Not created implicitly: an empty row and no row mean the same thing
     * to every caller, and creating one on read would write to the database from
     * a GET.
     */
    public static function current(): ?self
    {
        return static::query()->orderBy('id')->first();
    }

    public function credential(string $key): ?string
    {
        $value = $this->credentials[$key] ?? null;

        return filled($value) ? (string) $value : null;
    }

    /**
     * Usable means: switched on, and every field required to actually open an
     * SMTP session is present.
     *
     * from_address is required alongside the connection details. Sending with an
     * empty From leaves Laravel's `hello@example.com` default in the envelope,
     * which fails SPF at every serious receiver - the mail leaves, and silently
     * lands in spam. A half-configured mailer is worse than none, because it
     * looks like it is working.
     */
    public function isUsable(): bool
    {
        return $this->is_enabled
            && filled($this->credential('host'))
            && filled($this->credential('username'))
            && filled($this->credential('password'))
            && filled($this->from_address);
    }

    /**
     * Connection details shaped for config('mail.mailers.smtp').
     */
    public function mailerConfig(): array
    {
        return [
            'transport' => 'smtp',
            'host' => $this->credential('host'),
            'port' => (int) ($this->credential('port') ?: 587),
            'encryption' => $this->credential('encryption') ?: 'tls',
            'username' => $this->credential('username'),
            'password' => $this->credential('password'),
            'timeout' => null,
        ];
    }

    /**
     * Last four characters of a stored secret, for display.
     *
     * The console must be able to show that a password IS set without ever
     * rendering it - an operator screenshotting the settings page should not be
     * leaking the credential.
     */
    public function masked(string $key): ?string
    {
        $value = $this->credential($key);

        if ($value === null) {
            return null;
        }

        return str_repeat('•', max(strlen($value) - 4, 4)).substr($value, -4);
    }

    /**
     * Merge submitted credentials over the stored ones.
     *
     * A blank field means "unchanged", never "clear it". The form renders masked
     * placeholders rather than real values, so submitting the page back
     * unmodified must not wipe the password - which is exactly what a naive
     * assignment would do.
     */
    public function mergeCredentials(array $incoming): void
    {
        $current = $this->credentials ?? [];

        foreach ($incoming as $key => $value) {
            if (filled($value)) {
                $current[$key] = $value;
            }
        }

        $this->credentials = $current;
    }
}
