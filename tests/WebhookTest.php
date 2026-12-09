<?php

declare(strict_types=1);

namespace Sureformation\Tests;

use PHPUnit\Framework\TestCase;
use Sureformation\Exception\SignatureVerificationException;
use Sureformation\Webhook;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test';

    private const BODY = '{"id":"evt_1","type":"formation.incorporated","environment":"test","created_at":"2026-12-09T10:00:00+00:00","data":{"id":"frm_1"}}';

    public function test_a_valid_signature_builds_the_event(): void
    {
        $now = 1_800_000_000;
        $header = Webhook::header(self::BODY, self::SECRET, $now);

        $event = Webhook::constructEvent(self::BODY, $header, self::SECRET, 300, $now + 10);

        $this->assertSame('formation.incorporated', $event->type);
        $this->assertSame('frm_1', $event->data['id']);
    }

    public function test_the_scheme_matches_the_server(): void
    {
        $expected = hash_hmac('sha256', '1800000000.'.self::BODY, self::SECRET);

        $this->assertSame('t=1800000000,v1='.$expected, Webhook::header(self::BODY, self::SECRET, 1_800_000_000));
    }

    public function test_a_stale_timestamp_is_rejected_at_the_300s_edge(): void
    {
        $now = 1_800_000_000;
        $header = Webhook::header(self::BODY, self::SECRET, $now);

        $this->assertTrue(Webhook::isValid(self::BODY, $header, self::SECRET, 300, $now + 300));
        $this->assertFalse(Webhook::isValid(self::BODY, $header, self::SECRET, 300, $now + 301));
    }

    public function test_a_tampered_body_or_wrong_secret_fails(): void
    {
        $now = 1_800_000_000;
        $header = Webhook::header(self::BODY, self::SECRET, $now);

        $this->assertFalse(Webhook::isValid(self::BODY.' ', $header, self::SECRET, 300, $now));
        $this->assertFalse(Webhook::isValid(self::BODY, $header, 'other', 300, $now));
    }

    public function test_any_matching_v1_is_accepted_during_a_secret_rotation(): void
    {
        $now = 1_800_000_000;
        $header = Webhook::header(self::BODY, 'old_secret', $now).',v1='.Webhook::sign(self::BODY, self::SECRET, $now);

        $this->assertTrue(Webhook::isValid(self::BODY, $header, self::SECRET, 300, $now));
    }

    public function test_a_missing_or_malformed_header_throws(): void
    {
        $this->expectException(SignatureVerificationException::class);
        Webhook::verifySignature(self::BODY, 'garbage', self::SECRET);
    }
}
