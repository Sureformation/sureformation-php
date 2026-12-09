<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\SureformationObject;

/**
 * Sandbox simulator (test keys only): move test formations and filings through review and the registry.
 */
final class SandboxService extends AbstractService
{
    /**
     * $outcome is one of approved, changes_requested, incorporated, rejected; $note is the reason for changes_requested and rejected.
     */
    public function simulateFormation(string $formationId, string $outcome, ?string $note = null, array $options = []): SureformationObject
    {
        return $this->post('sandbox/formations/'.self::id($formationId).'/simulate', array_filter(['outcome' => $outcome, 'note' => $note], static fn ($v) => $v !== null), $options);
    }

    /** outcome is accepted or rejected. */
    public function simulateFiling(string $filingId, string $outcome, ?string $note = null, array $options = []): SureformationObject
    {
        return $this->post('sandbox/filings/'.self::id($filingId).'/simulate', array_filter(['outcome' => $outcome, 'note' => $note], static fn ($v) => $v !== null), $options);
    }

    /**
     * Add test credit to your sandbox balance. $amount is in minor units (100 to 1,000,000).
     */
    public function topUp(string $market, int $amount, array $options = []): SureformationObject
    {
        return $this->post('sandbox/balance/top-up', ['market' => $market, 'amount' => $amount], $options);
    }
}
