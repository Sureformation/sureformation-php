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
    /**
     * The balance, billing method and saved card in one market.
     *
     * @param  string  $market  `uk` or `ie`: the API keeps a separate balance per market.
     */
    public function retrieve(string $market, array $options = []): SureformationObject
    {
        return $this->get('balance', ['market' => $market], $options);
    }

    /**
     * The balance ledger in one market, newest first.
     *
     * @param  string  $market  `uk` or `ie`.
     * @param  array{limit?: int, cursor?: string}  $params
     */
    public function entries(string $market, array $params = [], array $options = []): Collection
    {
        return $this->list('balance/entries', ['market' => $market, ...$params], $options);
    }
}
