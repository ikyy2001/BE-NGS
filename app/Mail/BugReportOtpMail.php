<?php

namespace App\Mail;

use App\Models\BugReportOtp;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BugReportOtpMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public string $code, public string $reference) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Kode OTP Cek Laporan Bug Bounty '.$this->reference);
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.bug-report-otp',
            with: ['minutes' => BugReportOtp::TTL_MINUTES],
        );
    }
}
