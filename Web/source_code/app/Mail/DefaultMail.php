<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class DefaultMail extends Mailable
{
    use Queueable, SerializesModels;

    public $subject;

    public $body;

    public $redirectUrl;

    /**
     * Initialize the mailable with subject and body content.
     *
     * @param  array|string|null  $body  - The content of the email. Accepts an array with keys:
     *                                   'title', 'description', 'image', 'footer_links', 'links', 'button_link', 'button_text'
     * @param  string  $subject  - The subject line of the email.
     */
    public function __construct($subject = null, $body = null)
    {
        $this->subject = $subject;
        $this->body = $body;
    }

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        /*
         * Reply-To is set by IntegrationConfigTenancyBootstrapper when a
         * workspace has no SMTP of its own and the mail is going out over
         * Kafaat's account. The From address in that case must stay Kafaat's,
         * because that is the domain SPF/DKIM authorise for the sending server -
         * so Reply-To is what actually routes a reply back to the company.
         *
         * Laravel has no native config key for this; the bootstrapper writes
         * mail.reply_to.* and this reads it. Null on the tenant-SMTP path, where
         * From is already the tenant and no redirection is wanted.
         */
        $replyToAddress = config('mail.reply_to.address');

        return new Envelope(
            subject: $this->subject ?? 'Mail From '.globalSetting('company_name', 'base'),
            replyTo: filled($replyToAddress)
                ? [new Address($replyToAddress, config('mail.reply_to.name') ?: '')]
                : [],
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.default-mail',
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
