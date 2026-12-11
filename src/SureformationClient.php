<?php

declare(strict_types=1);

namespace Sureformation;

use InvalidArgumentException;
use Sureformation\Service\BalanceService;
use Sureformation\Service\CompanyService;
use Sureformation\Service\CustomerService;
use Sureformation\Service\DocumentService;
use Sureformation\Service\EventService;
use Sureformation\Service\FilingService;
use Sureformation\Service\FormationService;
use Sureformation\Service\NameCheckService;
use Sureformation\Service\OfficeAddressService;
use Sureformation\Service\PartnerService;
use Sureformation\Service\ProductService;
use Sureformation\Service\SandboxService;
use Sureformation\Service\ServiceRequestService;
use Sureformation\Service\WebhookEndpointService;

/**
 * Sure Formation Partner API client.
 *
 *   $sf = new Sureformation\SureformationClient('sf_test_...');
 *   $formation = $sf->formations->create([...]);
 *
 * Test or live is decided by the key: sf_test_... talks to the sandbox host, sf_live_... to the live host.
 * Pass base_url to override.
 *
 * Options: base_url, timeout (30 s), connect_timeout (10 s), max_retries (2), max_retry_delay (30 s),
 * http_client (a Guzzle ClientInterface), handler (a Guzzle handler, for tests), sleep, user_agent, headers.
 */
final class SureformationClient
{
    public readonly PartnerService $partner;

    public readonly FormationService $formations;

    public readonly CompanyService $companies;

    public readonly FilingService $filings;

    public readonly ServiceRequestService $serviceRequests;

    public readonly DocumentService $documents;

    public readonly ProductService $products;

    public readonly OfficeAddressService $officeAddresses;

    public readonly NameCheckService $nameCheck;

    public readonly BalanceService $balance;

    public readonly CustomerService $customers;

    public readonly WebhookEndpointService $webhookEndpoints;

    public readonly EventService $events;

    public readonly SandboxService $sandbox;

    private readonly HttpTransport $transport;

    /**
     * @param  array<string, mixed>  $options
     */
    public function __construct(private readonly string $apiKey, private readonly array $options = [])
    {
        if (! preg_match('/^sf_(test|live)_/', $apiKey)) {
            throw new InvalidArgumentException('A Sure Formation API key starts with sf_test_ or sf_live_.');
        }

        $this->transport = new HttpTransport($apiKey, $options);
        $this->partner = new PartnerService($this->transport);
        $this->formations = new FormationService($this->transport);
        $this->companies = new CompanyService($this->transport);
        $this->filings = new FilingService($this->transport);
        $this->serviceRequests = new ServiceRequestService($this->transport);
        $this->documents = new DocumentService($this->transport);
        $this->products = new ProductService($this->transport);
        $this->officeAddresses = new OfficeAddressService($this->transport);
        $this->nameCheck = new NameCheckService($this->transport);
        $this->balance = new BalanceService($this->transport);
        $this->customers = new CustomerService($this->transport);
        $this->webhookEndpoints = new WebhookEndpointService($this->transport);
        $this->events = new EventService($this->transport);
        $this->sandbox = new SandboxService($this->transport);
    }

    /** "test" or "live", from the key prefix. */
    public function environment(): string
    {
        return Environment::fromKey($this->apiKey);
    }

    public function isTest(): bool
    {
        return $this->environment() === Environment::TEST;
    }

    public function baseUrl(): string
    {
        return $this->transport->baseUrl();
    }

    /**
     * Call any endpoint the SDK has no method for yet.
     *
     * @param  array<string, mixed>|null  $query
     * @param  array<string, mixed>|null  $body
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>}  $options
     * @return array{status: int, body: array<string, mixed>|string, headers: array<string, list<string>>}
     */
    public function request(string $method, string $path, ?array $query = null, ?array $body = null, array $options = []): array
    {
        return $this->transport->request($method, $path, $query, $body, $options);
    }
}
