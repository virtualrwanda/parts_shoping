<?php
namespace App\Mail;
use Illuminate\Mail\Mailable;
class NewsletterConfirmation extends Mailable
{
    public function __construct(public string $confirmationUrl) {}
    public function build() { return $this->subject('Confirm your PSS product newsletter')->view('emails.newsletter-confirmation'); }
}
