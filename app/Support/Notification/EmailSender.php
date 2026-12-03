<?php

namespace App\Support\Notification;

interface EmailSender
{
    public function send(string $to, string $subject, string $body): void;
}
