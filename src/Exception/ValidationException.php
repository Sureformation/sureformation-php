<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * The request body or query is not valid (422 validation_failed). $errors maps each field to its messages.
 */
class ValidationException extends SureformationException {}
