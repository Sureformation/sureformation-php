<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * Too many requests (429 rate_limited). The SDK already retried; retryAfter() says how long to wait.
 */
class RateLimitException extends SureformationException
{
    public function retryAfter(): ?int
    {
        $value = $this->headers['Retry-After'][0] ?? $this->headers['retry-after'][0] ?? null;

        return $value !== null && is_numeric($value) ? (int) $value : null;
    }
}
