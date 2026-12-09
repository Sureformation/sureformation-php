<?php

declare(strict_types=1);

namespace Sureformation\Exception;

use RuntimeException;
use Throwable;

/**
 * Base class for every error the SDK throws.
 *
 * API errors are RFC 7807 problem+json documents, and carry their fields:
 * {"type", "title", "status", "detail", "code", "request_id"} plus "errors" on a 422.
 */
class SureformationException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $problem  The decoded problem document, including any extra members.
     * @param  array<string, list<string>>  $headers
     * @param  array<string, list<string>>  $errors  Field errors of a 422 validation_failed.
     */
    public function __construct(
        string $message,
        public readonly ?string $problemType = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $title = null,
        public readonly ?string $detail = null,
        public readonly ?string $requestId = null,
        public readonly ?int $httpStatus = null,
        public readonly array $problem = [],
        public readonly array $headers = [],
        public readonly array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $httpStatus ?? 0, $previous);
    }

    /**
     * Build the right subclass for a problem document.
     *
     * @param  array<string, mixed>  $problem
     * @param  array<string, list<string>>  $headers
     */
    public static function fromResponse(int $status, array $problem, array $headers = []): self
    {
        $code = isset($problem['code']) ? (string) $problem['code'] : null;

        $class = match (true) {
            in_array($code, IdempotencyException::CODES, true) => IdempotencyException::class,
            $status === 401 => AuthenticationException::class,
            $status === 402 => PaymentFailedException::class,
            $status === 403 => PermissionException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 => ConflictException::class,
            $status === 422 && $code === 'validation_failed' => ValidationException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 => ApiErrorException::class,
            default => InvalidRequestException::class,
        };

        $title = isset($problem['title']) ? (string) $problem['title'] : null;
        $detail = isset($problem['detail']) ? (string) $problem['detail'] : null;
        $requestId = $problem['request_id'] ?? ($headers['Request-Id'][0] ?? $headers['request-id'][0] ?? null);
        $errors = is_array($problem['errors'] ?? null) ? $problem['errors'] : [];
        $message = trim(($title ?? 'Sure Formation API error (HTTP '.$status.')').($detail !== null ? ' '.$detail : ''));

        return new $class(
            $message,
            isset($problem['type']) ? (string) $problem['type'] : null,
            $code,
            $title,
            $detail,
            $requestId !== null ? (string) $requestId : null,
            $status,
            $problem,
            $headers,
            $errors,
        );
    }
}
