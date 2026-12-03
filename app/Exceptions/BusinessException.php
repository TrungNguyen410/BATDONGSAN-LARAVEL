<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use RuntimeException;
use Throwable;

/**
 * Laravel counterpart of Spring's ResponseStatusException: an HTTP status plus a Vietnamese message
 * shown to the user. Rendered in bootstrap/app.php and, like a handled ResponseStatusException, not logged.
 */
class BusinessException extends RuntimeException implements ShouldntReport
{
    public function __construct(
        private readonly int $status,
        string $message,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public function status(): int
    {
        return $this->status;
    }

    public static function badRequest(string $message): self
    {
        return new self(400, $message);
    }

    public static function unauthorized(string $message = 'Yêu cầu đăng nhập'): self
    {
        return new self(401, $message);
    }

    public static function forbidden(string $message = 'Truy cập bị từ chối'): self
    {
        return new self(403, $message);
    }

    public static function notFound(string $message): self
    {
        return new self(404, $message);
    }

    public static function conflict(string $message): self
    {
        return new self(409, $message);
    }

    public static function unprocessable(string $message): self
    {
        return new self(422, $message);
    }

    public static function tooManyRequests(): self
    {
        return new self(429, 'Quá nhiều yêu cầu. Vui lòng thử lại sau.');
    }

    public static function serviceUnavailable(string $message): self
    {
        return new self(503, $message);
    }
}
