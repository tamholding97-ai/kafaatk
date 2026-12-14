<?php

namespace App\Services\Platform;

use App\Mail\Platform\PlatformNotice;
use App\Models\Central\PlatformMailSetting;
use App\Models\Central\Tenant;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mail Kafaat sends to a customer about their subscription.
 *
 * Distinct from tenant mail in two ways that matter:
 *
 *  1. It runs in CENTRAL context, usually from a webhook or a scheduled command,
 *     where no tenant is initialised. IntegrationConfigTenancyBootstrapper never
 *     fires, so the SMTP configuration has to be applied here explicitly.
 *  2. It is always from Kafaat, never from the workspace. These messages are
 *     about the commercial relationship - a receipt, a failed card, a workspace
 *     about to lock - so they must not look like they came from the customer's
 *     own HR department.
 *
 * SENDING NEVER BREAKS THE CALLER. Every failure is caught and logged. The
 * callers are payment webhooks and the nightly billing sweep: a webhook that
 * throws because an SMTP host is unreachable gets retried by Stripe and the
 * payment is applied twice, and a sweep that dies halfway leaves the rest of the
 * fleet unswept. Mail is the least important thing happening in either.
 */
class PlatformMailer
{
    /** Config keys this touches, captured and restored around every send. */
    private const MANAGED = [
        'mail.default',
        'mail.mailers.smtp',
        'mail.from.address',
        'mail.from.name',
        'mail.reply_to.address',
        'mail.reply_to.name',
    ];

    /**
     * Send one platform message to a workspace's administrator.
     *
     * @param  array<string,string>  $lines  body paragraphs
     * @param  array{text:string,url:string}|null  $action  optional call to action
     */
    public function toTenant(
        Tenant $tenant,
        string $subject,
        array $lines,
        ?array $action = null,
    ): bool {
        $recipient = $tenant->admin_email;

        if (blank($recipient)) {
            Log::warning('Platform mail skipped: tenant has no admin_email', ['tenant' => $tenant->id]);

            return false;
        }

        $setting = PlatformMailSetting::current();

        if (! $setting || ! $setting->isUsable()) {
            /*
             * Logged at warning, not error, and deliberately not thrown. An
             * operator who has not configured mail yet should see a clear trail
             * rather than a stream of exceptions from the billing sweep.
             */
            Log::warning('Platform mail not configured; message not sent', [
                'tenant' => $tenant->id,
                'subject' => $subject,
            ]);

            return false;
        }

        $original = [];
        foreach (self::MANAGED as $key) {
            $original[$key] = config($key);
        }

        try {
            config([
                'mail.default' => 'smtp',
                'mail.mailers.smtp' => $setting->mailerConfig(),
                'mail.from.address' => $setting->from_address,
                'mail.from.name' => $setting->from_name ?: 'Kafaat',
                // Always from Kafaat: these are our messages, not the tenant's.
                'mail.reply_to.address' => null,
                'mail.reply_to.name' => null,
            ]);

            Mail::forgetMailers();

            Mail::to($recipient)->send(new PlatformNotice(
                subject: $subject,
                greeting: $tenant->name ?: $tenant->id,
                lines: $lines,
                action: $action,
            ));

            return true;
        } catch (Throwable $e) {
            Log::error('Platform mail failed', [
                'tenant' => $tenant->id,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);

            return false;
        } finally {
            // Restore whatever was here, and drop the resolved mailer, so a
            // subsequent tenant-context send cannot inherit platform credentials.
            config($original);
            Mail::forgetMailers();
        }
    }

    /** Convenience: the workspace's own URL, used in most of these messages. */
    public function workspaceUrl(Tenant $tenant): string
    {
        return 'https://'.$tenant->primaryDomain();
    }

    /** The page a customer pays on, reachable even while suspended. */
    public function checkoutUrl(Tenant $tenant): string
    {
        return 'https://'.config('tenancy_domains.root').'/checkout/'.$tenant->id;
    }
}
