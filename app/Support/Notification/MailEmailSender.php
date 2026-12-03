<?php

namespace App\Support\Notification;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;

/** Plain-text mail, like Java's SmtpEmailSender. Uses MAIL_MAILER (log in development). */
class MailEmailSender implements EmailSender
{
    public function send(string $to, string $subject, string $body): void
    {
        Mail::raw($body, function (Message $message) use ($to, $subject) {
            $message->to($to)->subject($subject);
        });
    }
}
