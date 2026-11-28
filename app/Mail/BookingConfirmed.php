<?php

namespace App\Mail;

use App\Models\Booking;
use App\Services\EmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * The confirmation the guest receives. Its subject, wording and look all come
 * from the host's own template, resolved by `App\Services\EmailTemplate`, so the
 * editor's preview and this mail cannot drift apart.
 */
class BookingConfirmed extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Booking $booking) {}

    public function envelope(): Envelope
    {
        $host = $this->booking->user;

        return new Envelope(
            subject: $this->template()->subjectFor($this->booking),
            replyTo: [new Address($host->booking_notification_email, $host->display_name)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.booking-confirmed',
            text: 'mail.booking-confirmed-text',
            with: ['email' => $this->template()->data($this->booking)],
        );
    }

    /**
     * Resolved from the container rather than held as state, so the mailable
     * stays serializable for the queue.
     */
    private function template(): EmailTemplate
    {
        return app(EmailTemplate::class);
    }
}
