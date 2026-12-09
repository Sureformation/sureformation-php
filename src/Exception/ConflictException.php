<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * The resource is not in a state that allows this (409), for example formation_not_editable or order_not_payable.
 */
class ConflictException extends SureformationException {}
