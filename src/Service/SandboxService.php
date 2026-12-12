<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\SureformationObject;

/**
 * Sandbox simulator (test keys only): move test formations and filings through review and the registry, and play our
 * team's decision on an Irish company claim.
 */
final class SandboxService extends AbstractService
{
    /**
     * $outcome is one of approved, changes_requested, incorporated, rejected. $params is the note (the reason for
     * changes_requested and rejected) or an array of `note` and, with incorporated, `incorporated_on` (YYYY-MM-DD,
     * up to 3 years ago) to backdate the company and its first filing dates.
     *
     * @param  string|array{note?: string, incorporated_on?: string}|null  $params
     */
    public function simulateFormation(string $formationId, string $outcome, string|array|null $params = null, array $options = []): SureformationObject
    {
        $params = is_array($params) ? $params : ['note' => $params];

        return $this->post('sandbox/formations/'.self::id($formationId).'/simulate', array_filter(['outcome' => $outcome] + $params, static fn ($v) => $v !== null), $options);
    }

    /** outcome is accepted or rejected. */
    public function simulateFiling(string $filingId, string $outcome, ?string $note = null, array $options = []): SureformationObject
    {
        return $this->post('sandbox/filings/'.self::id($filingId).'/simulate', array_filter(['outcome' => $outcome, 'note' => $note], static fn ($v) => $v !== null), $options);
    }

    /**
     * Play our team's check on an Irish company added by number while its claim_status is "pending". $outcome is
     * claim_verified (returns the company) or claim_rejected (removes the company; returns an empty object).
     */
    public function simulateCompany(string $companyId, string $outcome, array $options = []): SureformationObject
    {
        return $this->post('sandbox/companies/'.self::id($companyId).'/simulate', ['outcome' => $outcome], $options);
    }

    /**
     * Add test credit to your sandbox balance. $amount is in minor units (100 to 1,000,000).
     */
    public function topUp(string $market, int $amount, array $options = []): SureformationObject
    {
        return $this->post('sandbox/balance/top-up', ['market' => $market, 'amount' => $amount], $options);
    }
}
