<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * The key is missing, wrong, expired or revoked (401 unauthenticated).
 */
class AuthenticationException extends SureformationException {}
