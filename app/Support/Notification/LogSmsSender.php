<?php

namespace App\Support\Notification;

use Illuminate\Support\Facades\Log;

/**
 * Development sender (SMS_DRIVER=log): writes the message to the application log instead of calling eSMS,
 * the same way MAIL_MAILER=log does for e-mail. Java has no equivalent; it always used eSMS.
 */
class LogSmsSender implements SmsSender
{
    public function send(string $phone, string $message): void
    {
        Log::info('SMS to '.$phone.': '.$message);
    }
}
