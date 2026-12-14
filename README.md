# sureformation/sureformation-php

[![Packagist](https://img.shields.io/packagist/v/sureformation/sureformation-php.svg)](https://packagist.org/packages/sureformation/sureformation-php) [![CI](https://github.com/Sureformation/sureformation-php/actions/workflows/tests.yml/badge.svg)](https://github.com/Sureformation/sureformation-php/actions/workflows/tests.yml) [![License: MIT](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

The official PHP library for the Sure Formation Partner API. Form UK and Irish companies, file for them, and follow their progress by webhook.

- PHP 8.2+ and Guzzle 7.
- The base URL comes from the key: `sf_test_…` talks to `https://api-sandbox.sureformation.co.uk/v1` and `sf_live_…` to `https://api.sureformation.co.uk/v1`. Pass `base_url` to override.
- Retries 429, 5xx and network errors with exponential backoff and honours `Retry-After`.
- Sends an `Idempotency-Key` on every POST and reuses it on each retry. You can set your own.
- One exception class per error type; every API exception carries `errorCode`, `requestId`, `title`, `detail` and (on 422) `errors`.
- Cursor auto-pagination and webhook signature verification.

## Install

```bash
composer require sureformation/sureformation-php
```

## Quickstart: a UK formation, end to end

```php
use Sureformation\SureformationClient;

$sf = new SureformationClient(getenv('SUREFORMATION_API_KEY')); // sf_test_...

// 1. Is the name free?
$check = $sf->nameCheck->check('uk', 'Acme Widgets Ltd');
// Optional, UK only: check the ending against the company type (private_shares, private_guarantee, plc, llp)
// $check = $sf->nameCheck->check('uk', 'Acme Widgets Ltd', [], 'private_shares');
if (! $check['can_proceed']) {
    exit($check['message']);
}

// 2. Create the formation (safe to retry: the SDK sends an Idempotency-Key).
$formation = $sf->formations->create([
    'market' => 'uk',
    'package' => 'basic',
    'company_name' => 'Acme Widgets Ltd',
    'external_reference' => 'ORDER-1001',
    'metadata' => ['source' => 'checkout'],
]);

// 3. Fill it in with the sub-resources.
$sf->formations->updateRegisteredOffice($formation->id, [/* address fields */]);
$sf->formations->addPerson($formation->id, [/* director fields */]);
$sf->formations->updateDeclarations($formation->id, [/* declarations */]);

// 4. Pay (from your balance, or your card) and send it for review.
$sf->formations->submit($formation->id, ['billing_method' => 'balance']);

// 5. Follow it: webhooks (below), or poll.
$formation = $sf->formations->retrieve($formation->id);
echo $formation->status;

// 6. When it is incorporated, download the certificate.
foreach ($sf->formations->documents($formation->id) as $document) {
    file_put_contents($document['name'], $sf->documents->download($document['id']));
}
```

## An Irish formation

Same calls, with `'market' => 'ie'`. Irish companies are filed with the CRO, and a late filing can carry a fee you pay with `filings->payLateFee()` (the `filing.late_fee_due` webhook tells you).

Irish formations and filings are signed on CRO signature pages. `formations->signatures($id)` shows who still has to sign (`status`: `not_requested`, `pending`, `signed`). Create the formation with `'signature_collection' => 'sure_formation'` (default) or `'partner'`; with `partner`, download the pages from the `signature_pages` URL, have them signed and send the scan with `formations->uploadSignedSignaturePages($id, $path)`. For a filing, `filings->signaturePages($id)` returns the PDF bytes once it is `awaiting_signature` and `filings->uploadSignedSignaturePages($id, $path)` sends the signed pages back. `companies->uploadDocument($id, 'minutes', $path, ['title' => 'AGM 2025', 'metadata' => ['year' => '2025']])` keeps a historic document with a company.

```php
$sf->nameCheck->check('ie', 'Acme Widgets Limited');
$formation = $sf->formations->create(['market' => 'ie', 'package' => 'basic', 'company_name' => 'Acme Widgets Limited']);

// What can be filed for a company you hold (types and their fields), then start a filing: "B1" is an Irish annual return form.
$sf->companies->services($companyId);
$filing = $sf->companies->createFiling($companyId, ['type' => 'B1', 'data' => [/* the type's fields */]]);
$sf->filings->submit($filing->id, ['billing_method' => 'card']);
// A filing with a late fee due: pay it.
$sf->filings->payLateFee($filing->id);
```

## Webhooks

Create an endpoint once (the secret comes back only here), then verify every delivery.

```php
$endpoint = $sf->webhookEndpoints->create([
    'url' => 'https://example.com/hooks/sureformation',
    'events' => ['formation.incorporated', 'filing.updated', 'payment.failed'],
]);
// store $endpoint->secret
```

```php
$payload = file_get_contents('php://input');           // the RAW body
$header = $_SERVER['HTTP_SUREFORMATION_SIGNATURE'] ?? '';

try {
    $event = Sureformation\Webhook::constructEvent($payload, $header, getenv('SUREFORMATION_WEBHOOK_SECRET'));
} catch (Sureformation\Exception\SignatureVerificationException $e) {
    http_response_code(400);
    exit;
}

if ($event->type === 'formation.incorporated') {
    $formation = $event->data;
}
http_response_code(200);
```

The header is `Sureformation-Signature: t=<unix>,v1=<hex HMAC-SHA256 of "t.body">`. The check compares in constant time, rejects a timestamp more than 300 seconds old (`$tolerance`) and accepts any matching `v1`, so it keeps working while you rotate a secret. Delivery is at least once: deduplicate on `$event->id` (also the `Sureformation-Event-Id` header).

Events: `formation.submitted`, `formation.changes_requested`, `formation.approved`, `formation.filed`, `formation.incorporated`, `formation.rejected`, `formation.cancelled`, `formation.documents_ready`, `filing.updated`, `filing.late_fee_due`, `service_request.updated`, `payment.failed`, `balance.low`, `company.status_changed`, `company.confirmation_statement_due`, `company.accounts_due`, `formation.signatures_required`, `formation.signatures_completed`, `filing.awaiting_signature`, `company.claim_verified`, `company.claim_rejected`.

## Sandbox: simulate outcomes

A `sf_test_` key never files anything or charges anything. Top up, then move a submitted formation along; the same webhooks fire as live.

```php
$sf->sandbox->topUp('uk', 50000);                                   // minor units
$sf->sandbox->simulateFormation($formation->id, 'incorporated');     // approved | changes_requested | incorporated | rejected
$sf->sandbox->simulateFiling($filing->id, 'accepted');               // accepted | rejected
$sf->sandbox->simulateFormation($formation->id, 'incorporated', ['incorporated_on' => '2025-01-15']); // backdated
$sf->sandbox->simulateCompany($company->id, 'claim_verified');       // claim_verified | claim_rejected (Irish claims)
```

## Resources

| Property | Methods |
|---|---|
| `partner` | `retrieve` |
| `formations` | `all`, `create`, `retrieve`, `update`, `submit`, `cancel`, `events`, `documents`, `uploadDocument`, `uploadSignedSignaturePages`, `signatures`, `updateCompany`, `updateRegisteredOffice`, `addPerson`, `updatePerson`, `removePerson`, `addShareClass`, `removeShareClass`, `addShareholding`, `removeShareholding`, `updateGuarantees`, `updateCompliance`, `updateDeclarations` |
| `companies` | `all`, `create` (import), `retrieve`, `update`, `refresh`, `b1Prefill`, `services`, `documents`, `uploadDocument`, `filings`, `createFiling`, `serviceRequests`, `createServiceRequest` |
| `filings` | `retrieve`, `update`, `submit`, `cancel`, `uploadFile`, `uploadSignedSignaturePages`, `signaturePages`, `payLateFee` |
| `serviceRequests` | `retrieve`, `submit` |
| `documents` | `download` |
| `products` | `all` |
| `officeAddresses` | `all` |
| `nameCheck` | `check` |
| `balance` | `retrieve`, `entries` |
| `customers` | `all`, `create`, `retrieve`, `update` |
| `webhookEndpoints` | `all`, `create`, `retrieve`, `update`, `remove`, `rotateSecret` |
| `events` | `all`, `retrieve` |
| `sandbox` | `simulateFormation`, `simulateFiling`, `simulateCompany`, `topUp` |

Each call returns a `Sureformation\SureformationObject`: read fields as properties or array keys (`$f->status`, `$f['customer_id']`); nested objects are plain arrays. Lists return a `Collection`. If an endpoint has no method yet, `$sf->request('GET', 'path', $query, $body)` calls it. Money is an integer in minor units (pence or cent). List filters on formations and companies: `limit` (1 to 100), `customer_id`, `external_reference`, `created_from`, `created_to`, `q`, `status`.

## Pagination

```php
foreach ($sf->formations->all(['limit' => 100, 'status' => 'draft'])->autoPagingIterator() as $formation) {
    // fetches the next page with cursor = meta.next_cursor as you go
}
```

## Errors

```php
use Sureformation\Exception\{ValidationException, PaymentFailedException, ConflictException, RateLimitException, SureformationException};

try {
    $sf->formations->submit($id);
} catch (PaymentFailedException $e) {   // 402 insufficient_balance, no_card, card_declined...
} catch (ValidationException $e) {      // 422 validation_failed: $e->errors['company_name'][0]
} catch (ConflictException $e) {        // 409 formation_not_editable, order_not_payable...
} catch (RateLimitException $e) {       // 429, after the SDK's own retries: $e->retryAfter()
} catch (SureformationException $e) {   // everything else, including ApiConnectionException
    error_log($e->errorCode.' '.$e->requestId);
}
```

| Status / code | Exception |
|---|---|
| 401 | `AuthenticationException` |
| 402 | `PaymentFailedException` |
| 403 | `PermissionException` |
| 404 | `NotFoundException` |
| 409 | `ConflictException` |
| 409/422 `idempotency_*` | `IdempotencyException` |
| 422 `validation_failed` | `ValidationException` |
| other 4xx | `InvalidRequestException` |
| 429 | `RateLimitException` |
| 5xx | `ApiErrorException` |
| no response | `ApiConnectionException` |

## Testing your integration

Inject a Guzzle `MockHandler` with the `handler` option (see `tests/ClientTest.php`), or use the `sleep` option to skip waits. In Laravel, use the companion package and `Sureformation::fake()`.

## Docs

https://developers.sureformation.co.uk. MIT licensed.
