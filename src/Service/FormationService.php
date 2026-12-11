<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;
use Sureformation\SureformationObject;

/**
 * Formations (UK and Irish): create, build up with the sub-resource methods, submit, cancel, download documents.
 * Money is in minor units (pence / cent).
 */
final class FormationService extends AbstractService
{
    /**
     * @param  array{limit?: int, cursor?: string, market?: string, status?: string, customer_id?: string, external_reference?: string, created_from?: string, created_to?: string, q?: string}  $params
     */
    public function all(array $params = [], array $options = []): Collection
    {
        return $this->list('formations', $params, $options);
    }

    /**
     * @param  array{market: string, package: string, company_name: string, services?: list<string>, same_name_consent?: bool, signature_collection?: string, customer_id?: string, external_reference?: string, metadata?: array<string, mixed>}  $params
     * @param  array{idempotency_key?: string|null, headers?: array<string, string>}  $options
     */
    public function create(array $params, array $options = []): SureformationObject
    {
        return $this->post('formations', $params, $options);
    }

    public function retrieve(string $formationId, array $options = []): SureformationObject
    {
        return $this->get('formations/'.self::id($formationId), [], $options);
    }

    /**
     * @param  array{customer_id?: string|null, metadata?: array<string, mixed>, external_reference?: string|null}  $params
     */
    public function update(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->patch('formations/'.self::id($formationId), $params, $options);
    }

    /**
     * Pay for the formation and send it for review. billing_method: "balance" or "card" (your default when left out).
     *
     * @param  array{billing_method?: string|null}  $params
     */
    public function submit(string $formationId, array $params = [], array $options = []): SureformationObject
    {
        return $this->post('formations/'.self::id($formationId).'/submit', $params, $options);
    }

    public function cancel(string $formationId, array $options = []): SureformationObject
    {
        return $this->post('formations/'.self::id($formationId).'/cancel', [], $options);
    }

    /**
     * @param  array{limit?: int, cursor?: string}  $params
     */
    public function events(string $formationId, array $params = [], array $options = []): Collection
    {
        return $this->list('formations/'.self::id($formationId).'/events', $params, $options);
    }

    public function documents(string $formationId, array $options = []): Collection
    {
        return $this->list('formations/'.self::id($formationId).'/documents', [], $options);
    }

    /**
     * Upload a document (multipart). $file is a path, or ['contents' => ..., 'filename' => ...].
     *
     * @param  string|array{contents: string, filename: string}  $file
     */
    public function uploadDocument(string $formationId, string $type, string|array $file, array $options = []): SureformationObject
    {
        return $this->upload('formations/'.self::id($formationId).'/documents', ['type' => $type], $file, $options);
    }

    /**
     * Upload the signed CRO signature pages (Irish formations, PDF). Same as uploadDocument() with type "signed_signature_pages".
     *
     * @param  string|array{contents: string, filename: string}  $file
     */
    public function uploadSignedSignaturePages(string $formationId, string|array $file, array $options = []): SureformationObject
    {
        return $this->uploadDocument($formationId, 'signed_signature_pages', $file, $options);
    }

    /**
     * Who still has to sign the CRO signature pages (Irish formations only; a UK formation answers 404).
     * status: not_requested, pending or signed. With signature_collection "partner", download signature_pages,
     * have them signed and send the scan with uploadSignedSignaturePages().
     */
    public function signatures(string $formationId, array $options = []): SureformationObject
    {
        return $this->get('formations/'.self::id($formationId).'/signatures', [], $options);
    }

    /** @param  array<string, mixed>  $params */
    public function updateCompany(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->put('formations/'.self::id($formationId).'/company', $params, $options);
    }

    /**
     * Send an address in `registered_office`, or `use_office_service: true` (optionally with `office_address_id`) for an office supplied with an ordered product.
     *
     * @param  array<string, mixed>  $params
     */
    public function updateRegisteredOffice(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->put('formations/'.self::id($formationId).'/registered-office', $params, $options);
    }

    /**
     * A person's service address can be `use_service_address_service: true` (optionally with `service_address_id`) for an address supplied with an ordered product.
     *
     * @param  array<string, mixed>  $params
     */
    public function addPerson(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->post('formations/'.self::id($formationId).'/people', $params, $options);
    }

    /** @param  array<string, mixed>  $params */
    public function updatePerson(string $formationId, string $personId, array $params, array $options = []): SureformationObject
    {
        return $this->put('formations/'.self::id($formationId).'/people/'.self::id($personId), $params, $options);
    }

    public function removePerson(string $formationId, string $personId, array $options = []): SureformationObject
    {
        return $this->delete('formations/'.self::id($formationId).'/people/'.self::id($personId), $options);
    }

    /** @param  array<string, mixed>  $params */
    public function addShareClass(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->post('formations/'.self::id($formationId).'/share-classes', $params, $options);
    }

    public function removeShareClass(string $formationId, string $shareClassId, array $options = []): SureformationObject
    {
        return $this->delete('formations/'.self::id($formationId).'/share-classes/'.self::id($shareClassId), $options);
    }

    /** @param  array<string, mixed>  $params */
    public function addShareholding(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->post('formations/'.self::id($formationId).'/shareholdings', $params, $options);
    }

    public function removeShareholding(string $formationId, string $shareholdingId, array $options = []): SureformationObject
    {
        return $this->delete('formations/'.self::id($formationId).'/shareholdings/'.self::id($shareholdingId), $options);
    }

    /**
     * @param  array{guarantees: list<array{person_id: string, amount: int}>}  $params
     */
    public function updateGuarantees(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->put('formations/'.self::id($formationId).'/guarantees', $params, $options);
    }

    /** @param  array<string, mixed>  $params */
    public function updateCompliance(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->put('formations/'.self::id($formationId).'/compliance', $params, $options);
    }

    /** @param  array<string, mixed>  $params */
    public function updateDeclarations(string $formationId, array $params, array $options = []): SureformationObject
    {
        return $this->put('formations/'.self::id($formationId).'/declarations', $params, $options);
    }
}
