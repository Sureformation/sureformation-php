<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * The request was understood but refused (any other 4xx, for example 422 formation_not_ready). See errorCode and detail.
 */
class InvalidRequestException extends SureformationException {}
