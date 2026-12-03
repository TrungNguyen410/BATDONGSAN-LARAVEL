<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Port of GlobalExceptionHandler for a server-rendered app:
 * - JSON clients get Java's ApiError body;
 * - a failed form submission goes back to the form with the message;
 * - a page that cannot be shown renders an error view with the same status code.
 */
class ErrorResponder
{
    private const SENSITIVE_INPUTS = [
        'password',
        'current_password',
        'new_password',
        'new_password_confirmation',
        'otp_code',
    ];

    public function respond(Request $request, int $status, string $message): Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'timestamp' => now()->toIso8601ZuluString(),
                'status' => $status,
                'error' => Response::$statusTexts[$status] ?? 'Error',
                'message' => $message,
                'fieldErrors' => (object) [],
            ], $status);
        }

        if (! $request->isMethod('GET')) {
            return back()
                ->withInput($request->except(self::SENSITIVE_INPUTS))
                ->withErrors(['general' => $message]);
        }

        if ($status === 401) {
            return redirect()->guest(route('login'))->withErrors(['general' => $message]);
        }

        return response()->view('errors.status', ['status' => $status, 'message' => $message], $status);
    }
}
