<?php

namespace Modules\Notification\Services;

use App\Mail\DefaultMail;
use Illuminate\Support\Facades\Mail;

class MailService
{
    public function send($subject, $recipients, $body)
    {
        // Validate mail config before sending
        if (! $this->isMailConfigured()) {
            if (globalSetting('skip_mail_configuration', 'base') == 1) {
                return true;
            } else {
                throwException('Mail configuration is not properly set. Please check your .env or mail settings.');
            }
        }

        $recipients = is_array($recipients) ? $recipients : [$recipients];

        foreach ($recipients as $email) {
            $mailable = new DefaultMail($subject, $body);

            if (globalSetting('mail_send_method', 'integration') == 'queue') {
                Mail::to($email)->queue($mailable);
            } else {
                Mail::to($email)->send($mailable);
            }
        }
    }

    /**
     * Can this send at all - by the tenant's own SMTP, or by Kafaat's?
     *
     * This used to check the tenant's integration settings and nothing else, so
     * a workspace with no SMTP was refused outright ("Mail configuration is not
     * properly set") even once a platform fallback existed. Nine of ten live
     * workspaces have no SMTP, so that check alone would have kept the fallback
     * permanently unreachable.
     *
     * Deliberately asks the same two questions the bootstrapper answers, in the
     * same order, so the two cannot disagree about whether mail is sendable.
     */
    protected function isMailConfigured(): bool
    {
        $mailHost = globalSetting('mail_host', 'integration');
        $mailUser = globalSetting('mail_username', 'integration');
        $mailPassword = globalSetting('mail_password', 'integration');

        if (! empty($mailHost) && ! empty($mailUser) && ! empty($mailPassword)) {
            return true;
        }

        // Fall back to Kafaat's account. Reads the central model rather than
        // config so it is unaffected by whether the bootstrapper has run yet.
        return (bool) \App\Models\Central\PlatformMailSetting::current()?->isUsable();
    }
}
