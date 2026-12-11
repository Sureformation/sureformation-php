<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;
use Sureformation\SureformationObject;

/**
 * Webhook endpoints. The signing secret comes back only from create() and rotateSecret().
 */
final class WebhookEndpointService extends AbstractService
{
    public function all(array $options = []): Collection
    {
        return $this->list('webhook-endpoints', [], $options);
    }

    /**
     * A new endpoint always starts enabled: `enabled` may be `true` or left out (use update() to switch it off).
     *
     * @param  array{url: string, events: list<string>, description?: string|null, enabled?: true}  $params
     */
    public function create(array $params, array $options = []): SureformationObject
    {
        return $this->post('webhook-endpoints', $params, $options);
    }

    public function retrieve(string $endpointId, array $options = []): SureformationObject
    {
        return $this->get('webhook-endpoints/'.self::id($endpointId), [], $options);
    }

    /**
     * `enabled: false` switches the endpoint off; `true` switches it back on after it was turned off for failing.
     *
     * @param  array{url?: string, events?: list<string>, description?: string|null, enabled?: bool}  $params
     */
    public function update(string $endpointId, array $params, array $options = []): SureformationObject
    {
        return $this->patch('webhook-endpoints/'.self::id($endpointId), $params, $options);
    }

    public function remove(string $endpointId, array $options = []): SureformationObject
    {
        return $this->delete('webhook-endpoints/'.self::id($endpointId), $options);
    }

    public function rotateSecret(string $endpointId, array $options = []): SureformationObject
    {
        return $this->post('webhook-endpoints/'.self::id($endpointId).'/rotate-secret', [], $options);
    }
}
