<?php

namespace App\Mail\Platform;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * One mailable for every message Kafaat sends a customer about their
 * subscription: welcome, receipt, failed payment, workspace locked, reactivated.
 *
 * Deliberately one class rather than seven. They differ only in subject and
 * body copy; seven near-identical Mailables and seven near-identical Blade
 * templates is how a mail layer becomes unmaintainable, and it makes changing
 * the shared branding a seven-file edit.
 */
class PlatformNotice extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int,string>  $lines  body paragraphs, plain text
     * @param  array{text:string,url:string}|null  $action
     */
    /**
     * $subject is deliberately UNTYPED.
     *
     * Illuminate\Mail\Mailable already declares `public $subject` with no type,
     * and PHP refuses to redeclare an inherited untyped property with a type:
     * "Type of ...::$subject must not be defined (as in class Mailable)" - a
     * fatal at class-load, not a runtime error, so it takes down anything that
     * merely mentions the class.
     */
    public function __construct(
        $subject,
        public string $greeting,
        public array $lines,
        public ?array $action = null,
    ) {
        $this->subject = $subject;

        /*
         * Also exposed under a DIFFERENT name for the view.
         *
         * Mailable::buildViewData() collects public properties by reflection but
         * skips any declared on Mailable itself - and $subject is one of those.
         * So `{{ $subject }}` in the Blade was undefined: every message rendered
         * with an empty <title> and emitted a warning. Passing it under a name
         * the base class does not own is what actually gets it there.
         */
        $this->heading = $subject;
    }

    /** The subject, under a name Mailable does not already own. */
    public string $heading = '';

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subject);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.platform-notice');
    }
}
