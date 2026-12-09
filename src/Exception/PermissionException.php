<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * The key cannot do this (403): missing_scope, ip_not_allowed, api_access_disabled or market_not_enabled.
 */
class PermissionException extends SureformationException {}
