<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\SureformationObject;

/**
 * Company name availability (and restricted words) before you create a formation.
 */
final class NameCheckService extends AbstractService
{
    /**
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>}  $options
     * @param  string|null  $companyType  UK only: `private_shares`, `private_guarantee`, `plc` or `llp`, so the ending is checked against the type. The API rejects it for `ie`.
     */
    public function check(string $market, string $name, array $options = [], ?string $companyType = null): SureformationObject
    {
        $query = ['market' => $market, 'name' => $name];
        if ($companyType !== null) {
            $query['company_type'] = $companyType;
        }

        return $this->get('name-check', $query, $options);
    }
}
