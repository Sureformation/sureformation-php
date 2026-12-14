<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\Collection;
use Sureformation\SureformationObject;

/**
 * Companies: the ones you formed and the ones you imported with their authentication code.
 */
final class CompanyService extends AbstractService
{
    /**
     * @param  array{limit?: int, cursor?: string, market?: string, status?: string, customer_id?: string, external_reference?: string, created_from?: string, created_to?: string, q?: string}  $params
     */
    public function all(array $params = [], array $options = []): Collection
    {
        return $this->list('companies', $params, $options);
    }

    /**
     * Import an existing company.
     *
     * @param  array{market: string, company_number: string, authentication_code: string, company_name?: string|null}  $params
     */
    public function create(array $params, array $options = []): SureformationObject
    {
        return $this->post('companies', $params, $options);
    }

    public function retrieve(string $companyId, array $options = []): SureformationObject
    {
        return $this->get('companies/'.self::id($companyId), [], $options);
    }

    /**
     * @param  array{customer_id?: string|null, metadata?: array<string, mixed>, external_reference?: string|null}  $params
     */
    public function update(string $companyId, array $params, array $options = []): SureformationObject
    {
        return $this->patch('companies/'.self::id($companyId), $params, $options);
    }

    /**
     * Re-read the company from Companies House or the CRO (once per company every 10 minutes) and return it updated.
     * A `company.updated` webhook lists what changed.
     */
    public function refresh(string $companyId, array $options = []): SureformationObject
    {
        return $this->post('companies/'.self::id($companyId).'/refresh', [], $options);
    }

    /**
     * Irish companies: what a new B1 (annual return) starts from, read fresh from the CRO, keyed by the B1 `data`
     * fields (register_directors, register_secretaries, register_office, members, annual_return_date, made_up_to...).
     */
    public function b1Prefill(string $companyId, array $options = []): SureformationObject
    {
        return $this->get('companies/'.self::id($companyId).'/filings/B1/prefill', [], $options);
    }

    public function services(string $companyId, array $options = []): Collection
    {
        return $this->list('companies/'.self::id($companyId).'/services', [], $options);
    }

    public function documents(string $companyId, array $options = []): Collection
    {
        return $this->list('companies/'.self::id($companyId).'/documents', [], $options);
    }

    /**
     * Keep a historic document with the company (multipart; PDF, PNG or JPG up to 10 MB). $type is one of
     * certificate_of_incorporation, articles, constitution, register, minutes, annual_return, accounts, other.
     * $file is a path, or ['contents' => ..., 'filename' => ...].
     *
     * @param  string|array{contents: string, filename: string}  $file
     * @param  array{title?: string|null, metadata?: array<string, string>|null}  $params
     */
    public function uploadDocument(string $companyId, string $type, string|array $file, array $params = [], array $options = []): SureformationObject
    {
        $fields = ['type' => $type];
        if (isset($params['title'])) {
            $fields['title'] = $params['title'];
        }
        foreach ($params['metadata'] ?? [] as $key => $value) {
            $fields['metadata['.$key.']'] = (string) $value;
        }

        return $this->upload('companies/'.self::id($companyId).'/documents', $fields, $file, $options);
    }

    /**
     * @param  array{limit?: int, cursor?: string, status?: string}  $params
     */
    public function filings(string $companyId, array $params = [], array $options = []): Collection
    {
        return $this->list('companies/'.self::id($companyId).'/filings', $params, $options);
    }

    /**
     * Start a filing (for example a confirmation statement or an annual return).
     *
     * @param  array{type: string, data?: array<string, mixed>|null}  $params
     */
    public function createFiling(string $companyId, array $params, array $options = []): SureformationObject
    {
        return $this->post('companies/'.self::id($companyId).'/filings', $params, $options);
    }

    /**
     * @param  array{limit?: int, cursor?: string}  $params
     */
    public function serviceRequests(string $companyId, array $params = [], array $options = []): Collection
    {
        return $this->list('companies/'.self::id($companyId).'/service-requests', $params, $options);
    }

    /**
     * @param  array{type: string, answers?: array<string, mixed>|null, files?: array<string, mixed>|null}  $params
     */
    public function createServiceRequest(string $companyId, array $params, array $options = []): SureformationObject
    {
        return $this->post('companies/'.self::id($companyId).'/service-requests', $params, $options);
    }
}
