<?php

namespace App\Providers;

use App\Support\Notification\EmailSender;
use App\Support\Notification\EsmsSmsSender;
use App\Support\Notification\LogSmsSender;
use App\Support\Notification\MailEmailSender;
use App\Support\Notification\SmsSender;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(EmailSender::class, MailEmailSender::class);
        $this->app->bind(SmsSender::class, fn () => config('services.sms.driver') === 'esms'
            ? new EsmsSmsSender()
            : new LogSmsSender());
    }

    public function boot(): void
    {
        //
    }
}
