<?php

declare(strict_types=1);

namespace Sureformation\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Sureformation\Exception\ApiConnectionException;
use Sureformation\Exception\ApiErrorException;
use Sureformation\Exception\AuthenticationException;
use Sureformation\Exception\ConflictException;
use Sureformation\Exception\IdempotencyException;
use Sureformation\Exception\InvalidRequestException;
use Sureformation\Exception\NotFoundException;
use Sureformation\Exception\PaymentFailedException;
use Sureformation\Exception\PermissionException;
use Sureformation\Exception\RateLimitException;
use Sureformation\Exception\SureformationException;
use Sureformation\Exception\ValidationException;
use Sureformation\SureformationClient;

final class ClientTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $history = [];

    /** @var list<float> */
    private array $sleeps = [];

    /**
     * @param  list<Response|\Throwable>  $queue
     * @param  array<string, mixed>  $options
     */
    private function client(array $queue, string $key = 'sf_test_abc', array $options = []): SureformationClient
    {
        $this->history = [];
        $this->sleeps = [];
        $stack = HandlerStack::create(new MockHandler($queue));
        $stack->push(Middleware::history($this->history));

        return new SureformationClient($key, ['handler' => $stack, 'sleep' => function (float $s): void {
            $this->sleeps[] = $s;
        }] + $options);
    }

    private static function json(int $status, array $body, array $headers = []): Response
    {
        return new Response($status, ['Content-Type' => $status >= 400 ? 'application/problem+json' : 'application/json'] + $headers, json_encode($body));
    }

    private static function problem(int $status, string $code, array $extra = []): Response
    {
        return self::json($status, ['type' => 'https://developers.sureformation.co.uk/errors#'.$code, 'code' => $code, 'title' => 'Title '.$code, 'status' => $status, 'detail' => 'Detail', 'request_id' => 'req_1'] + $extra);
    }

    private function request(int $i = 0): RequestInterface
    {
        return $this->history[$i]['request'];
    }

    public function test_the_base_url_comes_from_the_key_prefix(): void
    {
        $this->assertSame('https://api-sandbox.sureformation.co.uk/v1', (new SureformationClient('sf_test_x'))->baseUrl());
        $this->assertSame('https://api.sureformation.co.uk/v1', (new SureformationClient('sf_live_x'))->baseUrl());
        $this->assertSame('http://localhost/v1', (new SureformationClient('sf_live_x', ['base_url' => 'http://localhost/v1/']))->baseUrl());
        $this->assertTrue((new SureformationClient('sf_test_x'))->isTest());
    }

    public function test_a_bad_key_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new SureformationClient('nope');
    }

    public function test_get_sends_bearer_auth_and_unwraps_data(): void
    {
        $sf = $this->client([self::json(200, ['data' => ['id' => 'frm_1', 'object' => 'formation', 'status' => 'draft']])]);

        $formation = $sf->formations->retrieve('frm_1');

        $this->assertSame('draft', $formation->status);
        $this->assertSame('draft', $formation['status']);
        $this->assertSame('Bearer sf_test_abc', $this->request()->getHeaderLine('Authorization'));
        $this->assertSame('https://api-sandbox.sureformation.co.uk/v1/formations/frm_1', (string) $this->request()->getUri());
        $this->assertStringStartsWith('sureformation-php/', $this->request()->getHeaderLine('User-Agent'));
        $this->assertFalse($this->request()->hasHeader('Idempotency-Key'));
    }

    public function test_name_check_sends_company_type_only_when_given(): void
    {
        $sf = $this->client([
            self::json(200, ['data' => ['can_proceed' => true]]),
            self::json(200, ['data' => ['can_proceed' => true]]),
        ]);

        $sf->nameCheck->check('uk', 'Acme Widgets Ltd');
        $sf->nameCheck->check('uk', 'Acme Widgets LLP', [], 'llp');

        $this->assertStringNotContainsString('company_type', $this->request(0)->getUri()->getQuery());
        $this->assertStringContainsString('company_type=llp', $this->request(1)->getUri()->getQuery());
    }

    public function test_office_addresses_are_listed_with_filters(): void
    {
        $sf = $this->client([self::json(200, ['data' => [[
            'id' => 7,
            'label' => 'London office',
            'is_default' => true,
            'registered_office' => ['supplied' => true, 'products' => ['registered-office']],
            'service_address' => ['supplied' => false, 'products' => []],
        ]]])]);

        $addresses = $sf->officeAddresses->all(['product' => 'registered-office', 'jurisdiction' => 'england-wales']);

        $this->assertSame('GET', $this->request()->getMethod());
        $this->assertSame('/v1/office-addresses', $this->request()->getUri()->getPath());
        $this->assertStringContainsString('product=registered-office', $this->request()->getUri()->getQuery());
        $this->assertStringContainsString('jurisdiction=england-wales', $this->request()->getUri()->getQuery());
        $this->assertSame(7, $addresses->data[0]->id);
        $this->assertTrue($addresses->data[0]->registered_office['supplied']);
    }

    public function test_post_gets_an_idempotency_key_that_survives_retries(): void
    {
        $sf = $this->client([self::problem(503, 'server_error'), self::json(201, ['data' => ['id' => 'frm_1']])]);

        $sf->formations->create(['market' => 'uk', 'package' => 'basic', 'company_name' => 'Acme Ltd']);

        $this->assertCount(2, $this->history);
        $key = $this->request(0)->getHeaderLine('Idempotency-Key');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/', $key);
        $this->assertSame($key, $this->request(1)->getHeaderLine('Idempotency-Key'));
        $this->assertSame('{"market":"uk","package":"basic","company_name":"Acme Ltd"}', (string) $this->request(0)->getBody());
    }

    public function test_a_custom_idempotency_key_is_used(): void
    {
        $sf = $this->client([self::json(200, ['data' => []])]);

        $sf->formations->submit('frm_1', ['billing_method' => 'balance'], ['idempotency_key' => 'order-1']);

        $this->assertSame('order-1', $this->request()->getHeaderLine('Idempotency-Key'));
        $this->assertSame('POST', $this->request()->getMethod());
    }

    public function test_retry_after_is_honoured_and_exhausted_retries_throw(): void
    {
        $limited = fn () => new Response(429, ['Retry-After' => '3', 'Content-Type' => 'application/problem+json'], json_encode(['code' => 'rate_limited', 'title' => 'Too many requests.', 'status' => 429]));
        $sf = $this->client([$limited(), $limited(), $limited()]);

        try {
            $sf->partner->retrieve();
            $this->fail('Expected RateLimitException');
        } catch (RateLimitException $e) {
            $this->assertSame(3, $e->retryAfter());
            $this->assertSame('rate_limited', $e->errorCode);
        }

        $this->assertSame([3.0, 3.0], $this->sleeps);
        $this->assertCount(3, $this->history);
    }

    public function test_it_does_not_retry_a_4xx(): void
    {
        $sf = $this->client([self::problem(404, 'not_found')]);

        $this->expectException(NotFoundException::class);
        try {
            $sf->formations->retrieve('missing');
        } finally {
            $this->assertCount(1, $this->history);
        }
    }

    public function test_network_errors_are_retried_then_wrapped(): void
    {
        $failure = fn () => new ConnectException('boom', new Request('GET', 'x'));
        $sf = $this->client([$failure(), $failure(), $failure()]);

        $this->expectException(ApiConnectionException::class);
        $sf->partner->retrieve();
    }

    #[DataProvider('errorMap')]
    public function test_each_problem_maps_to_its_exception(int $status, string $code, string $class): void
    {
        $sf = $this->client([self::problem($status, $code)], options: ['max_retries' => 0]);

        try {
            $sf->partner->retrieve();
            $this->fail('Expected '.$class);
        } catch (SureformationException $e) {
            $this->assertInstanceOf($class, $e);
            $this->assertSame($code, $e->errorCode);
            $this->assertSame($status, $e->httpStatus);
            $this->assertSame('req_1', $e->requestId);
            $this->assertSame('https://developers.sureformation.co.uk/errors#'.$code, $e->problemType);
            $this->assertStringContainsString('Title '.$code, $e->getMessage());
        }
    }

    /**
     * @return array<string, array{int, string, class-string}>
     */
    public static function errorMap(): array
    {
        return [
            '401' => [401, 'unauthenticated', AuthenticationException::class],
            '402' => [402, 'insufficient_balance', PaymentFailedException::class],
            '403' => [403, 'missing_scope', PermissionException::class],
            '404' => [404, 'not_found', NotFoundException::class],
            '409' => [409, 'formation_not_editable', ConflictException::class],
            'in progress' => [409, 'idempotency_in_progress', IdempotencyException::class],
            'reused' => [422, 'idempotency_key_reused', IdempotencyException::class],
            '422 other' => [422, 'formation_not_ready', InvalidRequestException::class],
            '500' => [500, 'server_error', ApiErrorException::class],
        ];
    }

    public function test_validation_errors_expose_the_field_errors(): void
    {
        $sf = $this->client([self::problem(422, 'validation_failed', ['errors' => ['company_name' => ['The company name field is required.']]])]);

        try {
            $sf->formations->create([]);
            $this->fail('Expected ValidationException');
        } catch (ValidationException $e) {
            $this->assertSame(['company_name' => ['The company name field is required.']], $e->errors);
        }
    }

    public function test_cursor_auto_pagination_follows_next_cursor(): void
    {
        $sf = $this->client([
            self::json(200, ['data' => [['id' => 'a'], ['id' => 'b']], 'meta' => ['next_cursor' => 'c1']]),
            self::json(200, ['data' => [['id' => 'c']], 'meta' => ['next_cursor' => null]]),
        ]);

        $ids = [];
        foreach ($sf->formations->all(['limit' => 2, 'status' => 'draft'])->autoPagingIterator() as $formation) {
            $ids[] = $formation->id;
        }

        $this->assertSame(['a', 'b', 'c'], $ids);
        parse_str($this->request(1)->getUri()->getQuery(), $second);
        $this->assertSame(['cursor' => 'c1', 'limit' => '2', 'status' => 'draft'], $second);
    }

    public function test_list_filters_and_customer_endpoints(): void
    {
        $sf = $this->client([
            self::json(200, ['data' => [], 'meta' => ['next_cursor' => null]]),
            self::json(201, ['data' => ['id' => 'cus_1', 'object' => 'customer', 'notifications' => 'partner']]),
            self::json(200, ['data' => ['id' => 'frm_1', 'customer_id' => 'cus_1']]),
        ]);

        $sf->companies->all(['customer_id' => 'cus_1', 'external_reference' => 'A-1', 'created_from' => '2026-01-01', 'q' => 'acme']);
        $customer = $sf->customers->create(['name' => 'Ada', 'email' => 'ada@example.com', 'notifications' => 'partner']);
        $sf->formations->update('frm_1', ['customer_id' => $customer->id, 'metadata' => ['order' => 7]]);

        parse_str($this->request(0)->getUri()->getQuery(), $query);
        $this->assertSame('cus_1', $query['customer_id']);
        $this->assertSame('acme', $query['q']);
        $this->assertSame('https://api-sandbox.sureformation.co.uk/v1/customers', (string) $this->request(1)->getUri());
        $this->assertSame('PATCH', $this->request(2)->getMethod());
        $this->assertFalse($this->request(2)->hasHeader('Idempotency-Key'));
        $this->assertSame('{"customer_id":"cus_1","metadata":{"order":7}}', (string) $this->request(2)->getBody());
    }

    public function test_document_download_returns_raw_bytes(): void
    {
        $sf = $this->client([new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.7 raw')]);

        $this->assertSame('%PDF-1.7 raw', $sf->documents->download('doc_1'));
        $this->assertSame('https://api-sandbox.sureformation.co.uk/v1/documents/doc_1/download', (string) $this->request()->getUri());
    }

    public function test_uploads_are_multipart_with_an_idempotency_key(): void
    {
        $sf = $this->client([self::json(201, ['data' => ['id' => 'doc_1']])]);

        $sf->formations->uploadDocument('frm_1', 'id_proof', ['contents' => 'abc', 'filename' => 'id.pdf']);

        $request = $this->request();
        $this->assertStringStartsWith('multipart/form-data; boundary=', $request->getHeaderLine('Content-Type'));
        $body = (string) $request->getBody();
        $this->assertStringContainsString('name="type"', $body);
        $this->assertStringContainsString('filename="id.pdf"', $body);
        $this->assertNotSame('', $request->getHeaderLine('Idempotency-Key'));
    }

    public function test_irish_signature_endpoints(): void
    {
        $sf = $this->client([
            self::json(200, ['data' => ['formation_id' => 'frm_1', 'status' => 'pending', 'signers' => []]]),
            self::json(201, ['data' => ['id' => 'doc_1']]),
            new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-sig'),
            self::json(200, ['data' => ['id' => 'fil_1']]),
            self::json(201, ['data' => ['id' => 'doc_2', 'metadata' => ['year' => '2025']]]),
            self::problem(409, 'signatures_not_requested'),
        ]);

        $this->assertSame('pending', $sf->formations->signatures('frm_1')['status']);
        $this->assertSame('GET', $this->request(0)->getMethod());
        $this->assertStringEndsWith('/formations/frm_1/signatures', (string) $this->request(0)->getUri());

        $sf->formations->uploadSignedSignaturePages('frm_1', ['contents' => 'pdf', 'filename' => 's.pdf']);
        $this->assertStringContainsString('signed_signature_pages', (string) $this->request(1)->getBody());
        $this->assertNotSame('', $this->request(1)->getHeaderLine('Idempotency-Key'));

        $this->assertSame('%PDF-sig', $sf->filings->signaturePages('fil_1'));
        $this->assertStringEndsWith('/filings/fil_1/signature-pages', (string) $this->request(2)->getUri());

        $sf->filings->uploadSignedSignaturePages('fil_1', ['contents' => 'pdf', 'filename' => 's.pdf']);
        $this->assertStringContainsString('signed_signature_pages', (string) $this->request(3)->getBody());

        $sf->companies->uploadDocument('cmp_1', 'minutes', ['contents' => 'pdf', 'filename' => 'm.pdf'], ['title' => 'AGM', 'metadata' => ['year' => 2025]]);
        $body = (string) $this->request(4)->getBody();
        $this->assertStringEndsWith('/companies/cmp_1/documents', (string) $this->request(4)->getUri());
        $this->assertStringContainsString('name="type"', $body);
        $this->assertStringContainsString('name="title"', $body);
        $this->assertStringContainsString('name="metadata[year]"', $body);
        $this->assertNotSame('', $this->request(4)->getHeaderLine('Idempotency-Key'));

        try {
            $sf->formations->signatures('frm_2');
            $this->fail('Expected ConflictException');
        } catch (ConflictException $e) {
            $this->assertSame('signatures_not_requested', $e->errorCode);
        }
    }

    public function test_the_balance_and_its_ledger_are_read_per_market(): void
    {
        $sf = $this->client([self::json(200, ['data' => ['balance' => 0]]), self::json(200, ['data' => [], 'meta' => ['next_cursor' => null]])]);

        $sf->balance->retrieve('ie');
        iterator_to_array($sf->balance->entries('uk', ['limit' => 10]));

        $this->assertStringEndsWith('/balance?market=ie', (string) $this->request(0)->getUri());
        $this->assertStringContainsString('market=uk', (string) $this->request(1)->getUri()->getQuery());
        $this->assertStringContainsString('limit=10', (string) $this->request(1)->getUri()->getQuery());
    }

    public function test_sandbox_simulate_and_top_up(): void
    {
        $sf = $this->client([self::json(200, ['data' => []]), self::json(200, ['data' => []])]);

        $sf->sandbox->simulateFormation('frm_1', 'rejected', 'Name clash');
        $sf->sandbox->topUp('uk', 50000);

        $this->assertSame('{"outcome":"rejected","note":"Name clash"}', (string) $this->request(0)->getBody());
        $this->assertSame('{"market":"uk","amount":50000}', (string) $this->request(1)->getBody());
        $this->assertStringEndsWith('/sandbox/balance/top-up', (string) $this->request(1)->getUri());
    }

    public function test_companies_refresh_and_b1_prefill(): void
    {
        $sf = $this->client([self::json(200, ['data' => ['id' => 'co_1']]), self::json(200, ['data' => ['register_loaded' => true]])]);

        $sf->companies->refresh('co_1');
        $prefill = $sf->companies->b1Prefill('co_1');

        $this->assertSame('POST', $this->request(0)->getMethod());
        $this->assertStringEndsWith('/companies/co_1/refresh', (string) $this->request(0)->getUri());
        $this->assertSame('GET', $this->request(1)->getMethod());
        $this->assertStringEndsWith('/companies/co_1/filings/B1/prefill', (string) $this->request(1)->getUri());
        $this->assertTrue($prefill->register_loaded);
    }

    public function test_sandbox_backdates_an_incorporation_and_simulates_a_claim(): void
    {
        $sf = $this->client([self::json(200, ['data' => []]), self::json(200, ['data' => []])]);

        $sf->sandbox->simulateFormation('frm_1', 'incorporated', ['incorporated_on' => '2025-01-15']);
        $sf->sandbox->simulateCompany('co_1', 'claim_verified');

        $this->assertSame('{"outcome":"incorporated","incorporated_on":"2025-01-15"}', (string) $this->request(0)->getBody());
        $this->assertSame('{"outcome":"claim_verified"}', (string) $this->request(1)->getBody());
        $this->assertStringEndsWith('/sandbox/companies/co_1/simulate', (string) $this->request(1)->getUri());
    }
}
