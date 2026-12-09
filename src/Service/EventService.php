<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;
use Sureformation\SureformationObject;

/**
 * Events (the same objects sent to webhooks), kept for replay and reconciliation.
 */
final class EventService extends AbstractService
{
    /**
     * @param  array{limit?: int, cursor?: string, type?: string}  $params
     */
    public function all(array $params = [], array $options = []): Collection
    {
        return $this->list('events', $params, $options);
    }

    public function retrieve(string $eventId, array $options = []): SureformationObject
    {
        return $this->get('events/'.self::id($eventId), [], $options);
    }
}
