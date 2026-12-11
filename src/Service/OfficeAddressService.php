<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;

/**
 * The UK registered office and service addresses supplied with our address products.
 */
final class OfficeAddressService extends AbstractService
{
    /**
     * Each address has an integer `id`, a `label`, an `address`, its `jurisdictions`, `is_default`, and which products supply it as a
     * `registered_office` and as a `service_address`. Pass an `id` as `office_address_id` (formations->updateRegisteredOffice) or
     * `service_address_id` (formations->addPerson / updatePerson) after ordering one of those products.
     *
     * @param  array{product?: string, jurisdiction?: string}  $params
     */
    public function all(array $params = [], array $options = []): Collection
    {
        return $this->list('office-addresses', $params, $options);
    }
}
