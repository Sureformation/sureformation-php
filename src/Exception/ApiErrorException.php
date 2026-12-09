<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * Something went wrong on the Sure Formation side (5xx). The SDK already retried.
 */
class ApiErrorException extends SureformationException {}
