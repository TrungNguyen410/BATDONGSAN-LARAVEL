<?php

namespace Tests\Support;

use App\Support\Notification\EmailSender;

class RecordingEmailSender implements EmailSender
{
    /** @var list<array{to: string, subject: string, body: string}> */
    public array $sent = [];

    public function send(string $to, string $subject, string $body): void
    {
        $this->sent[] = compact('to', 'subject', 'body');
    }

    public function lastOtpFor(string $to): ?string
    {
        foreach (array_reverse($this->sent) as $mail) {
            if ($mail['to'] === $to && preg_match('/\b(\d{6})\b/', $mail['body'], $match)) {
                return $match[1];
            }
        }

        return null;
    }

    public function countTo(string $to): int
    {
        return count(array_filter($this->sent, fn (array $mail) => $mail['to'] === $to));
    }
}
