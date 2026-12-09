<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;
use Sureformation\HttpTransport;
use Sureformation\SureformationObject;

/**
 * Shared helpers for resource services. Every write method takes $options:
 * ['idempotency_key' => '...'] to set your own key (null to send none), ['headers' => [...]] for extra headers.
 * Without an idempotency_key every POST gets a fresh UUID that stays the same across the SDK's retries.
 */
abstract class AbstractService
{
    public function __construct(protected readonly HttpTransport $transport) {}

    /**
     * @param  array<string, mixed>  $query
     * @param  array{headers?: array<string, string>}  $options
     */
    protected function get(string $path, array $query = [], array $options = []): SureformationObject
    {
        return self::object($this->transport->request('GET', $path, $query, null, $options));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>}  $options
     */
    protected function post(string $path, array $body = [], array $options = []): SureformationObject
    {
        return self::object($this->transport->request('POST', $path, null, $body, $options));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array{headers?: array<string, string>}  $options
     */
    protected function patch(string $path, array $body = [], array $options = []): SureformationObject
    {
        return self::object($this->transport->request('PATCH', $path, null, $body, $options));
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array{headers?: array<string, string>}  $options
     */
    protected function put(string $path, array $body = [], array $options = []): SureformationObject
    {
        return self::object($this->transport->request('PUT', $path, null, $body, $options));
    }

    /**
     * @param  array{headers?: array<string, string>}  $options
     */
    protected function delete(string $path, array $options = []): SureformationObject
    {
        return self::object($this->transport->request('DELETE', $path, null, null, $options));
    }

    /**
     * A multipart upload: $fields are plain form fields, $file is a path, or ['contents' => string, 'filename' => string].
     *
     * @param  array<string, string>  $fields
     * @param  string|array{contents: string, filename: string}  $file
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>}  $options
     */
    protected function upload(string $path, array $fields, string|array $file, array $options = []): SureformationObject
    {
        if (is_string($file)) {
            if (! is_file($file)) {
                throw new \InvalidArgumentException('File not found: '.$file);
            }
            $file = ['contents' => (string) file_get_contents($file), 'filename' => basename($file)];
        }

        $parts = [];
        foreach ($fields as $name => $value) {
            $parts[] = ['name' => $name, 'contents' => (string) $value];
        }
        $parts[] = ['name' => 'file', 'contents' => $file['contents'], 'filename' => $file['filename']];

        return self::object($this->transport->request('POST', $path, null, null, ['multipart' => $parts] + $options));
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array{headers?: array<string, string>}  $options
     */
    protected function list(string $path, array $query = [], array $options = []): Collection
    {
        $response = $this->transport->request('GET', $path, $query, null, $options);
        $body = $response['body'];
        $items = array_map(
            static fn ($item) => is_array($item) ? new SureformationObject($item) : new SureformationObject(['value' => $item]),
            array_values(is_array($body['data'] ?? null) ? $body['data'] : []),
        );

        return new Collection($items, (array) ($body['meta'] ?? []), fn (array $next) => $this->list($path, $next, $options), $query);
    }

    protected static function id(string $id): string
    {
        return rawurlencode($id);
    }

    /**
     * @param  array{body: array<string, mixed>|string}  $response
     */
    private static function object(array $response): SureformationObject
    {
        $body = is_array($response['body']) ? $response['body'] : [];
        $data = $body['data'] ?? $body;

        return new SureformationObject(is_array($data) ? $data : ['value' => $data], (array) ($body['meta'] ?? []));
    }
}
