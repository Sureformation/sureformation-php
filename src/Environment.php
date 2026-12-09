<?php

declare(strict_types=1);

namespace Sureformation;

/**
 * Test (sandbox) or live, read from a key prefix: sf_test_... / sf_live_...
 */
final class Environment
{
    public const TEST = 'test';

    public const LIVE = 'live';

    public const LIVE_URL = 'https://api.sureformation.co.uk/v1';

    public const SANDBOX_URL = 'https://api-sandbox.sureformation.co.uk/v1';

    public static function fromKey(string $key): string
    {
        if (str_starts_with($key, 'sf_live_')) {
            return self::LIVE;
        }

        if (str_starts_with($key, 'sf_test_')) {
            return self::TEST;
        }

        throw new \InvalidArgumentException('Not a Sure Formation API key (expected sf_test_... or sf_live_...).');
    }

    /** The base URL for a key: live keys use the live host, test keys the sandbox host. */
    public static function baseUrl(string $key): string
    {
        return self::fromKey($key) === self::LIVE ? self::LIVE_URL : self::SANDBOX_URL;
    }
}
