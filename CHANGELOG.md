# Changelog

All notable changes to this package are documented here. The format follows Keep a Changelog; versions follow SemVer.

## 0.5.0 - 2026-12-14

- New `companies->refresh($companyId)` (`POST /companies/{id}/refresh`): re-reads the company from Companies House or the CRO (once per company every 10 minutes); a `company.updated` webhook lists what changed.
- New `companies->b1Prefill($companyId)` (`GET /companies/{id}/filings/B1/prefill`): Irish companies, what a new B1 starts from, read fresh from the CRO.
- New webhook event `company.updated`.

## 0.4.0 - 2026-12-13

- New `sandbox->simulateCompany($companyId, $outcome)` (`POST /sandbox/companies/{id}/simulate`): `claim_verified` or `claim_rejected` on an Irish company added by number.
- `sandbox->simulateFormation()` takes `['note' => ..., 'incorporated_on' => 'YYYY-MM-DD']` as its third argument (a string is still the note): `incorporated_on` backdates a simulated incorporation up to 3 years.
- Company `officers` carry `relationship_id` (Ireland, for B10 `officer_id` and `signatory_id`) or `birth_month` and `birth_year` (UK).

## 0.3.0 - 2026-12-11

- New `officeAddresses->all($params)` (`GET /office-addresses`): the UK registered office and service addresses supplied with our address products, with the products that supply each.
- `products` carry `addresses` (office address ids the product supplies, or `null`).
- `formations->updateRegisteredOffice()` accepts `use_office_service` and `office_address_id`; `addPerson()` and `updatePerson()` accept `use_service_address_service` and `service_address_id`. Formation `company.office_address_id` and each person's `service_address_id` are returned.

## 0.2.0 - 2026-12-11

- `products` include `company_type` on packages (the company a package forms; UK `private_shares`, `private_guarantee`, `plc`, `llp`; Ireland `ltd`, `dac`, `clg`), `null` on services.
- **Breaking:** `balance->retrieve($market)` and `balance->entries($market, $params)` take the market (`uk` or `ie`). The API requires it, so `retrieve()` without it got a 422.
- Webhook endpoints: `create()` documents `events` as required and `enabled` as `true` only (the API now accepts `enabled: true` on create).
- `nameCheck->check()` takes an optional fourth argument, `$companyType` (`private_shares`, `private_guarantee`, `plc` or `llp`; UK only), so the name ending is checked against the company type.

## 0.1.0 - 2026-12-09

- First release: formations (UK and Ireland), companies, filings, service requests, documents, products, name check, partner, balance, customers, webhook endpoints, events and the sandbox simulator.
- Retries 429, 5xx and network errors with backoff, honouring `Retry-After`; an automatic `Idempotency-Key` on every POST.
- One exception class per error type, cursor auto-pagination, and webhook signature verification (300 s tolerance).
- Irish signatures: `formations->signatures()`, `formations->uploadSignedSignaturePages()`, `signature_collection` on create, `filings->signaturePages()` and `filings->uploadSignedSignaturePages()`; `companies->uploadDocument()`; new webhook events `formation.signatures_required`, `formation.signatures_completed`, `filing.awaiting_signature`, `company.claim_verified` and `company.claim_rejected`.
