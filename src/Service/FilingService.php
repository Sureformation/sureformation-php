<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\SureformationObject;

/**
 * Company filings. Create them with CompanyService::createFiling().
 */
final class FilingService extends AbstractService
{
    public function retrieve(string $filingId, array $options = []): SureformationObject
    {
        return $this->get('filings/'.self::id($filingId), [], $options);
    }

    /**
     * @param  array{data: array<string, mixed>}  $params
     */
    public function update(string $filingId, array $params, array $options = []): SureformationObject
    {
        return $this->put('filings/'.self::id($filingId), $params, $options);
    }

    /**
     * @param  array{billing_method?: string|null}  $params
     */
    public function submit(string $filingId, array $params = [], array $options = []): SureformationObject
    {
        return $this->post('filings/'.self::id($filingId).'/submit', $params, $options);
    }

    public function cancel(string $filingId, array $options = []): SureformationObject
    {
        return $this->post('filings/'.self::id($filingId).'/cancel', [], $options);
    }

    /**
     * Attach a file to one field of the filing (multipart).
     *
     * @param  string|array{contents: string, filename: string}  $file
     */
    public function uploadFile(string $filingId, string $field, string|array $file, array $options = []): SureformationObject
    {
        return $this->upload('filings/'.self::id($filingId).'/files', ['field' => $field], $file, $options);
    }

    /**
     * Attach the signed CRO signature pages (PDF). Same as uploadFile() with field "signed_signature_pages".
     *
     * @param  string|array{contents: string, filename: string}  $file
     */
    public function uploadSignedSignaturePages(string $filingId, string|array $file, array $options = []): SureformationObject
    {
        return $this->uploadFile($filingId, 'signed_signature_pages', $file, $options);
    }

    /**
     * The raw PDF bytes of an Irish filing's CRO signature pages, once it is awaiting_signature
     * (the filing.awaiting_signature webhook tells you). 404 when there are none.
     */
    public function signaturePages(string $filingId, array $options = []): string
    {
        $response = $this->transport->request('GET', 'filings/'.self::id($filingId).'/signature-pages', null, null, ['raw' => true] + $options);

        return (string) $response['body'];
    }

    /**
     * Pay an Irish filing's CRO late filing fee.
     *
     * @param  array{billing_method?: string|null}  $params
     */
    public function payLateFee(string $filingId, array $params = [], array $options = []): SureformationObject
    {
        return $this->post('filings/'.self::id($filingId).'/late-fee/pay', $params, $options);
    }
}
