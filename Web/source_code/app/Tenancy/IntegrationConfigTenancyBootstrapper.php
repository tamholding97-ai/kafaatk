<?php

namespace App\Tenancy;

use Illuminate\Support\Facades\Mail;
use Stancl\Tenancy\Contracts\TenancyBootstrapper;
use Stancl\Tenancy\Contracts\Tenant;

/**
 * Applies each tenant's own mail and storage credentials.
 *
 * AppServiceProvider::boot() used to read these from the database and write
 * them into config. That is wrong here for two separate reasons:
 *
 *  1. It never runs with a tenant. A service provider boots during application
 *     bootstrap, long before the tenancy middleware resolves a host, so the
 *     default connection is still central - which has no `settings` or
 *     `integration_settings` table. The Schema::hasTable() guard therefore
 *     fails and NO configuration is applied at all. Under tenancy that code
 *     had quietly stopped working.
 *
 *  2. Even when it did run, it ran ONCE PER PROCESS. In a queue worker or
 *     Octane process serving many tenants in sequence, the first tenant's SMTP
 *     password, S3 keys and Pusher secret stayed in config for every tenant
 *     afterwards - one tenant's mail leaving over another tenant's credentials
 *     (docs/tenancy-audit.md §7.3).
 *
 * Running as a tenancy bootstrapper fixes both: it executes after the tenant
 * database is connected, and it runs again on every tenant switch. revert()
 * restores the central values so the worker returns to a clean state.
 *
 * BROADCASTING IS EXCLUDED, on purpose.
 *
 * Per-tenant Pusher credentials would require swapping the broadcast driver,
 * and Laravel registers channel authorization callbacks on the DRIVER INSTANCE
 * (BroadcastManager has no channel() method - Broadcast::channel() is
 * __call-forwarded to the default driver). Replacing or forgetting that driver
 * therefore discards every callback declared in routes/channels.php, leaving
 * zero registered channels: every private channel would fail to authorize and
 * notifications would silently stop for all users. scripts/verify_broadcasting.php
 * caught exactly that ("0 channels") when an earlier version of this class
 * called forgetDrivers().
 *
 * Broadcast isolation does not depend on separate Pusher apps anyway: channel
 * names are tenant-scoped (private-tenant.<id>.user.<id>) and every channel has
 * an authorization callback that checks tenant() - see routes/channels.php.
 * A shared Pusher app with authorized, tenant-scoped channels is safe; losing
 * authorization to gain separate apps would not be.
 */
class IntegrationConfigTenancyBootstrapper implements TenancyBootstrapper
{
    /** Config keys captured before the first override, restored on revert. */
    protected array $original = [];

    protected bool $bootstrapped = false;

    /**
     * Config keys this bootstrapper is allowed to touch. Anything not listed
     * is never modified, so a stray setting row cannot rewrite arbitrary
     * application config.
     */
    protected const MANAGED_KEYS = [
        'filesystems.default',
        'mail.default',
        'mail.mailers.smtp.host',
        'mail.mailers.smtp.port',
        'mail.mailers.smtp.encryption',
        'mail.mailers.smtp.username',
        'mail.mailers.smtp.password',
        'mail.from.address',
        'mail.from.name',

        // Set only on the platform-fallback path, cleared on the tenant-SMTP
        // path. Listed here so revert() restores it - otherwise a tenant's
        // Reply-To would survive into the next tenant's mail.
        'mail.reply_to.address',
        'mail.reply_to.name',
        'filesystems.disks.s3.key',
        'filesystems.disks.s3.secret',
        'filesystems.disks.s3.region',
        'filesystems.disks.s3.bucket',
        'filesystems.disks.s3.endpoint',
        'filesystems.disks.s3.use_path_style_endpoint',
    ];

    public function bootstrap(Tenant $tenant): void
    {
        // Capture the central baseline exactly once. Re-capturing on every
        // tenant would eventually store tenant A's SMTP password as the
        // "original" and restore it into central context on revert.
        if (! $this->bootstrapped) {
            foreach (self::MANAGED_KEYS as $key) {
                $this->original[$key] = config($key);
            }
            $this->bootstrapped = true;
        }

        $this->applyMail();
        $this->applyStorage();

        $this->forgetResolvedInstances();
    }

    public function revert(): void
    {
        if (! $this->bootstrapped) {
            return;
        }

        config($this->original);
        $this->forgetResolvedInstances();
        $this->bootstrapped = false;
    }

    protected function applyMail(): void
    {
        $host = globalSetting('mail_host', 'integration');

        // The workspace has its own SMTP: send as them, from their address.
        if (filled($host)) {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp.host' => $host,
                'mail.mailers.smtp.port' => (int) globalSetting('mail_port', 'integration'),
                'mail.mailers.smtp.encryption' => globalSetting('mail_encryption', 'integration'),
                'mail.mailers.smtp.username' => globalSetting('mail_username', 'integration'),
                'mail.mailers.smtp.password' => globalSetting('mail_password', 'integration'),
                'mail.from.address' => globalSetting('mail_from_address', 'integration'),
                'mail.from.name' => globalSetting('mail_from_name', 'integration'),
                'mail.reply_to.address' => null,
                'mail.reply_to.name' => null,
            ]);

            return;
        }

        $this->applyPlatformMailFallback();
    }

    /**
     * The workspace has no SMTP of its own: send over Kafaat's account.
     *
     * Nine of ten live workspaces are in this state, and before this their mail
     * fell through to the central mailer - which was `log`, so every password
     * reset and every notification was silently discarded.
     *
     * The identity is the delicate part. Three things have to be true at once:
     *
     *  - The envelope From must be KAFAAT'S address, because Kafaat's domain is
     *    what SPF and DKIM authorise for this SMTP server. Putting the tenant's
     *    address there is a forgery that every serious receiver either junks or
     *    rejects outright.
     *  - The employee should still see who it is from, so the display NAME is
     *    the tenant's company name. Address and display name are independent,
     *    and only the address is authenticated.
     *  - A reply must reach the company, not Kafaat's no-reply mailbox, so
     *    Reply-To points at the tenant.
     *
     * Net effect in a mail client: "Acme Ltd <no-reply@kafaatk.com>", replies go
     * to Acme. Honest about who sent it, useful to the recipient, and it passes
     * authentication.
     */
    protected function applyPlatformMailFallback(): void
    {
        $platform = \App\Models\Central\PlatformMailSetting::current();

        // Nothing configured centrally either. Leave config untouched rather
        // than half-applying: MailService checks isMailConfigured() and will
        // report the misconfiguration instead of failing mid-send.
        if (! $platform || ! $platform->isUsable()) {
            return;
        }

        $smtp = $platform->mailerConfig();

        /*
         * Reply-To is the tenant's own address when they have set one, even
         * though they have no SMTP - the two settings are independent, and a
         * company that filled in "from address" but never finished the SMTP
         * form still wants replies.
         */
        $tenantReplyTo = globalSetting('mail_from_address', 'integration');

        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $smtp['host'],
            'mail.mailers.smtp.port' => $smtp['port'],
            'mail.mailers.smtp.encryption' => $smtp['encryption'],
            'mail.mailers.smtp.username' => $smtp['username'],
            'mail.mailers.smtp.password' => $smtp['password'],

            // Authenticated sender: Kafaat. Display name: the workspace.
            'mail.from.address' => $platform->from_address,
            'mail.from.name' => globalSetting('company_name', 'base')
                ?: ($platform->from_name ?: 'Kafaat'),

            'mail.reply_to.address' => filled($tenantReplyTo) ? $tenantReplyTo : null,
            'mail.reply_to.name' => globalSetting('company_name', 'base') ?: null,
        ]);
    }

    protected function applyStorage(): void
    {
        $default = globalSetting('default_storage', 'integration');

        if (empty($default)) {
            return;
        }

        config(['filesystems.default' => $default]);

        if ($default !== 's3') {
            return;
        }

        config([
            'filesystems.disks.s3.key' => globalSetting('aws_access_key_id', 'integration'),
            'filesystems.disks.s3.secret' => globalSetting('aws_secret_access_key', 'integration'),
            'filesystems.disks.s3.region' => globalSetting('aws_default_region', 'integration'),
            'filesystems.disks.s3.bucket' => globalSetting('aws_bucket', 'integration'),
            'filesystems.disks.s3.endpoint' => globalSetting('aws_endpoint_url', 'integration'),
            'filesystems.disks.s3.use_path_style_endpoint' => (bool) globalSetting('aws_use_path_style_endpoint', 'integration'),
        ]);
    }

    /**
     * Drop cached DRIVERS, not the managers themselves.
     *
     * Config alone is not enough - the mailer and filesystem managers cache
     * resolved drivers, so an already-built mailer would keep the previous
     * tenant's SMTP connection.
     *
     * Broadcasting is deliberately NOT touched here - see the class docblock.
     */
    protected function forgetResolvedInstances(): void
    {
        Mail::forgetMailers();

        // Keeps the FilesystemManager (and any macros) alive.
        app('filesystem')->forgetDisk(['local', 'public', 's3']);
        app()->forgetInstance('filesystem.disk');
    }
}
