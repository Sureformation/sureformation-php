<?php

declare(strict_types=1);

namespace Sureformation;

use ArrayAccess;
use JsonSerializable;

/**
 * A resource returned by the API (delivery, quote, ride, event...). Read fields as properties or array keys:
 * $delivery->status, $delivery['tracking_url'], $delivery->price['total']. Nested objects stay plain arrays.
 *
 * @implements ArrayAccess<string, mixed>
 */
class SureformationObject implements ArrayAccess, JsonSerializable
{
    /**
     * @param  array<string, mixed>  $values  The "data" object.
     * @param  array<string, mixed>  $meta  The "meta" object (request_id, ...).
     */
    public function __construct(
        protected array $values = [],
        public readonly array $meta = [],
    ) {}

    public function __get(string $name): mixed
    {
        return $this->values[$name] ?? null;
    }

    public function __isset(string $name): bool
    {
        return isset($this->values[$name]);
    }

    public function offsetExists(mixed $offset): bool
    {
        return array_key_exists($offset, $this->values);
    }

    public function offsetGet(mixed $offset): mixed
    {
        return $this->values[$offset] ?? null;
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('Sureformation objects are read-only.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('Sureformation objects are read-only.');
    }

    public function requestId(): ?string
    {
        return isset($this->meta['request_id']) ? (string) $this->meta['request_id'] : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->values;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->values;
    }
}
