<?php

declare(strict_types=1);

namespace Sureformation;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\MultipartStream;
use GuzzleHttp\Psr7\Request;
use Psr\Http\Message\ResponseInterface;
use Sureformation\Exception\ApiConnectionException;
use Sureformation\Exception\SureformationException;

/**
 * Sends requests: Bearer auth, JSON, retries with backoff (429 / 5xx / network, honouring Retry-After),
 * and an automatic Idempotency-Key on every POST that is reused across retries.
 *
 * @internal Use SureformationClient.
 */
final class HttpTransport
{
    public const VERSION = '0.3.0';

    private const RETRYABLE_STATUSES = [429, 500, 502, 503, 504];

    private ClientInterface $http;

    private string $baseUrl;

    private int $maxRetries;

    private float $maxRetryDelay;

    /** @var callable(float): void */
    private $sleep;

    /**
     * @param  array{base_url?: string, timeout?: float, connect_timeout?: float, max_retries?: int, max_retry_delay?: float, http_client?: ClientInterface, handler?: callable|HandlerStack, sleep?: callable(float): void, user_agent?: string, headers?: array<string, string>, user_agent?: string}  $options
     */
    public function __construct(private readonly string $token, private readonly array $options = [])
    {
        $this->baseUrl = rtrim($options['base_url'] ?? Environment::baseUrl($token), '/');
        $this->maxRetries = max(0, (int) ($options['max_retries'] ?? 2));
        $this->maxRetryDelay = (float) ($options['max_retry_delay'] ?? 30.0);
        $this->sleep = $options['sleep'] ?? static function (float $seconds): void {
            usleep((int) round($seconds * 1_000_000));
        };
        $this->http = $options['http_client'] ?? new GuzzleClient(array_filter([
            'timeout' => (float) ($options['timeout'] ?? 30.0),
            'connect_timeout' => (float) ($options['connect_timeout'] ?? 10.0),
            'http_errors' => false,
            'allow_redirects' => false,
            'handler' => $options['handler'] ?? null,
        ], static fn ($value) => $value !== null));
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * @param  array<string, mixed>|null  $query
     * @param  array<string, mixed>|null  $body
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>, multipart?: list<array{name: string, contents: mixed, filename?: string}>, raw?: bool}  $requestOptions
     * @return array{status: int, body: array<string, mixed>|string, headers: array<string, list<string>>}
     */
    public function request(string $method, string $path, ?array $query = null, ?array $body = null, array $requestOptions = []): array
    {
        $method = strtoupper($method);
        $url = str_starts_with($path, 'http') ? $path : $this->baseUrl.'/'.ltrim($path, '/');

        if ($query) {
            $query = array_filter($query, static fn ($value) => $value !== null);
            if ($query !== []) {
                $url .= (str_contains($url, '?') ? '&' : '?').http_build_query(self::normaliseQuery($query), '', '&', PHP_QUERY_RFC3986);
            }
        }

        $headers = [
            'Authorization' => 'Bearer '.$this->token,
            'Accept' => 'application/json',
            'User-Agent' => trim('sureformation-php/'.self::VERSION.' PHP/'.PHP_VERSION.' '.($this->options['user_agent'] ?? '')),
        ] + ($this->options['headers'] ?? []);

        if ($method === 'POST') {
            $key = array_key_exists('idempotency_key', $requestOptions) ? $requestOptions['idempotency_key'] : self::uuid();
            if ($key !== null && $key !== '') {
                $headers['Idempotency-Key'] = $key;
            }
        }

        $payload = null;
        if (! empty($requestOptions['multipart'])) {
            $stream = new MultipartStream($requestOptions['multipart']);
            $headers['Content-Type'] = 'multipart/form-data; boundary='.$stream->getBoundary();
            $payload = (string) $stream;
        } elseif ($body !== null || in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
            $headers['Content-Type'] = 'application/json';
            $payload = json_encode($body === null || $body === [] ? new \stdClass : $body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
        }

        $headers = ($requestOptions['headers'] ?? []) + $headers;

        $attempt = 0;
        while (true) {
            try {
                $response = $this->http->send(new Request($method, $url, $headers, $payload), ['http_errors' => false]);
            } catch (ConnectException $e) {
                if ($attempt < $this->maxRetries) {
                    ($this->sleep)($this->backoff($attempt++, null));

                    continue;
                }

                throw new ApiConnectionException('Could not reach the Sureformation API: '.$e->getMessage(), previous: $e);
            } catch (GuzzleException $e) {
                throw new ApiConnectionException('Sureformation API request failed: '.$e->getMessage(), previous: $e);
            }

            $status = $response->getStatusCode();

            if (in_array($status, self::RETRYABLE_STATUSES, true) && $attempt < $this->maxRetries) {
                ($this->sleep)($this->backoff($attempt++, $response));

                continue;
            }

            return $this->decode($response, (bool) ($requestOptions['raw'] ?? false));
        }
    }

    /**
     * @return array{status: int, body: array<string, mixed>, headers: array<string, list<string>>}
     */
    private function decode(ResponseInterface $response, bool $raw = false): array
    {
        $status = $response->getStatusCode();
        $headers = $response->getHeaders();
        $text = (string) $response->getBody();

        if ($raw && $status < 400) {
            return ['status' => $status, 'body' => $text, 'headers' => $headers];
        }

        $decoded = $text === '' ? [] : json_decode($text, true);

        if (! is_array($decoded)) {
            if ($status >= 400) {
                throw SureformationException::fromResponse($status, ['title' => 'Unexpected non-JSON response (HTTP '.$status.').'], $headers);
            }
            $decoded = [];
        }

        if ($status >= 400) {
            throw SureformationException::fromResponse($status, $decoded, $headers);
        }

        return ['status' => $status, 'body' => $decoded, 'headers' => $headers];
    }

    private function backoff(int $attempt, ?ResponseInterface $response): float
    {
        $retryAfter = $response?->getHeaderLine('Retry-After');
        if ($retryAfter !== null && $retryAfter !== '' && is_numeric($retryAfter)) {
            return min($this->maxRetryDelay, max(0.0, (float) $retryAfter));
        }

        $base = min(8.0, 0.5 * (2 ** $attempt));

        return min($this->maxRetryDelay, $base / 2 + (mt_rand() / mt_getrandmax()) * ($base / 2));
    }

    /**
     * Booleans become true/false strings.
     *
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private static function normaliseQuery(array $query): array
    {
        return array_map(static fn ($value) => is_bool($value) ? ($value ? 'true' : 'false') : $value, $query);
    }

    public static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0F) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3F) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
