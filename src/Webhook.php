<?php

declare(strict_types=1);

namespace Sureformation;

use Sureformation\Exception\SignatureVerificationException;

/**
 * Verify Sureformation webhooks.
 *
 * Sureformation-Signature: t=<unix seconds>,v1=<hex HMAC-SHA256 of "<t>.<raw body>" keyed with the endpoint secret>.
 * Pass the RAW request body (file_get_contents('php://input')), never re-encoded JSON.
 *
 *   $event = Sureformation\Webhook::constructEvent($rawBody, $_SERVER['HTTP_SUREFORMATION_SIGNATURE'] ?? '', $secret);
 *   if ($event->type === 'formation.incorporated') { ... }
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'Sureformation-Signature';

    public const DEFAULT_TOLERANCE = 300;

    /**
     * @throws SignatureVerificationException
     */
    public static function verifySignature(string $payload, string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): void
    {
        if ($secret === '') {
            throw new SignatureVerificationException('No webhook signing secret was given.');
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$name, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($name === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($name === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            throw new SignatureVerificationException('The Sureformation-Signature header is missing or malformed.');
        }

        if ($tolerance > 0 && abs(($now ?? time()) - $timestamp) > $tolerance) {
            throw new SignatureVerificationException('The webhook timestamp is outside the tolerance window.');
        }

        $expected = self::sign($payload, $secret, $timestamp);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, strtolower($signature))) {
                return;
            }
        }

        throw new SignatureVerificationException('No signature matches the payload.');
    }

    public static function isValid(string $payload, string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): bool
    {
        try {
            self::verifySignature($payload, $header, $secret, $tolerance, $now);

            return true;
        } catch (SignatureVerificationException) {
            return false;
        }
    }

    /**
     * Verify, then decode the event ({id: "evt_...", type, environment, created_at, data}).
     *
     * @throws SignatureVerificationException
     */
    public static function constructEvent(string $payload, string $header, string $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): SureformationObject
    {
        self::verifySignature($payload, $header, $secret, $tolerance, $now);

        $event = json_decode($payload, true);
        if (! is_array($event) || ! isset($event['type'])) {
            throw new SignatureVerificationException('The webhook body is not a Sureformation event.');
        }

        return new SureformationObject($event);
    }

    public static function sign(string $payload, string $secret, int $timestamp): string
    {
        return hash_hmac('sha256', $timestamp.'.'.$payload, $secret);
    }

    /** Build a header, for your own tests. */
    public static function header(string $payload, string $secret, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return 't='.$timestamp.',v1='.self::sign($payload, $secret, $timestamp);
    }

    /** The Sureformation-Event-Id header's name, for de-duplication. */
    public const EVENT_ID_HEADER = 'Sureformation-Event-Id';

    public const EVENT_TYPE_HEADER = 'Sureformation-Event-Type';
}
