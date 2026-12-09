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
     * @param  array{url: string, events?: list<string>, description?: string|null, enabled?: bool}  $params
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
