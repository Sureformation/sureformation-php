<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * A webhook's Sureformation-Signature header is missing, malformed, outside the tolerance window or does not match.
 */
class SignatureVerificationException extends SureformationException {}
