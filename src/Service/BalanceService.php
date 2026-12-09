<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;
use Sureformation\SureformationObject;

/**
 * Your prepaid balance per market, and its ledger.
 */
final class BalanceService extends AbstractService
{
    public function retrieve(array $options = []): SureformationObject
    {
        return $this->get('balance', [], $options);
    }

    /**
     * @param  array{limit?: int, cursor?: string}  $params
     */
    public function entries(array $params = [], array $options = []): Collection
    {
        return $this->list('balance/entries', $params, $options);
    }
}
