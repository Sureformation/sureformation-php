<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * The Idempotency-Key was reused with a different request (422 idempotency_key_reused), or the first request
 * with that key is still running (409 idempotency_in_progress: retry shortly with the same key).
 */
class IdempotencyException extends SureformationException
{
    public const CODES = ['idempotency_key_reused', 'idempotency_in_progress', 'idempotency_key_required'];
}
