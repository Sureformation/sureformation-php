<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;
use Sureformation\SureformationObject;

/**
 * Your end customers. Attach one to a formation or company with customer_id.
 * notifications: "partner" (we email you, not them) or "customer" (we email them).
 */
final class CustomerService extends AbstractService
{
    /**
     * @param  array{limit?: int, cursor?: string, external_reference?: string, created_from?: string, created_to?: string, q?: string}  $params
     */
    public function all(array $params = [], array $options = []): Collection
    {
        return $this->list('customers', $params, $options);
    }

    /**
     * @param  array{name: string, email: string, phone?: string|null, external_reference?: string|null, metadata?: array<string, mixed>, notifications?: string}  $params
     */
    public function create(array $params, array $options = []): SureformationObject
    {
        return $this->post('customers', $params, $options);
    }

    public function retrieve(string $customerId, array $options = []): SureformationObject
    {
        return $this->get('customers/'.self::id($customerId), [], $options);
    }

    /**
     * @param  array{name?: string, email?: string, phone?: string|null, external_reference?: string|null, metadata?: array<string, mixed>, notifications?: string}  $params
     */
    public function update(string $customerId, array $params, array $options = []): SureformationObject
    {
        return $this->patch('customers/'.self::id($customerId), $params, $options);
    }
}
