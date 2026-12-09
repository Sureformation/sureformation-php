<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;

/**
 * The packages and services you can sell, with your prices.
 */
final class ProductService extends AbstractService
{
    /**
     * @param  array{market?: string}  $params
     */
    public function all(array $params = [], array $options = []): Collection
    {
        return $this->list('products', $params, $options);
    }
}
