<?php

use App\Exceptions\BusinessException;
use App\Exceptions\ErrorResponder;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\IpRateLimit;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\ValidateAuthenticatedSession;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // X-Forwarded-For is only honoured from these proxies (Java: app.security.trusted-proxies).
        $middleware->trustProxies(at: array_filter(array_map('trim', explode(',', (string) env(
            'TRUSTED_PROXIES',
            '127.0.0.1/32,10.0.0.0/8,172.16.0.0/12,192.168.0.0/16',
        )))));
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            ValidateAuthenticatedSession::class,
            IpRateLimit::class,
        ]);
        // Like the JWT filter, judge the session before `auth` does: otherwise `auth` lets an ended session
        // through and the controller runs with no user.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: ValidateAuthenticatedSession::class,
        );
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Laravel only leaves out password fields named "password"; the reset and change forms use these names.
        $exceptions->dontFlash(['new_password', 'new_password_confirmation', 'otp_code']);
        $exceptions->render(function (BusinessException $exception, Request $request) {
            return app(ErrorResponder::class)->respond($request, $exception->status(), $exception->getMessage());
        });
        // Java's NoResourceFoundException handler, for the JSON API only.
        $exceptions->render(function (NotFoundHttpException $exception, Request $request) {
            return $request->is('api/*')
                ? app(ErrorResponder::class)->respond($request, 404, 'Không tìm thấy tài nguyên')
                : null;
        });
    })->create();
