<?php

declare(strict_types=1);

namespace Sureformation\Service;

/**
 * Document downloads. List documents with FormationService::documents() or CompanyService::documents().
 */
final class DocumentService extends AbstractService
{
    /**
     * The raw file bytes of a document.
     */
    public function download(string $documentId, array $options = []): string
    {
        $response = $this->transport->request('GET', 'documents/'.self::id($documentId).'/download', null, null, ['raw' => true] + $options);

        return (string) $response['body'];
    }
}
