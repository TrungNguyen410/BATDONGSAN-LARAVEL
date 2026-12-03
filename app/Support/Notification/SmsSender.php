<?php

namespace App\Support\Notification;

interface SmsSender
{
    public function send(string $phone, string $message): void;
}
