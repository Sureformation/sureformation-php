<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\SureformationObject;

/**
 * Service requests on a company. Create them with CompanyService::createServiceRequest().
 */
final class ServiceRequestService extends AbstractService
{
    public function retrieve(string $serviceRequestId, array $options = []): SureformationObject
    {
        return $this->get('service-requests/'.self::id($serviceRequestId), [], $options);
    }

    /**
     * @param  array{billing_method?: string|null}  $params
     */
    public function submit(string $serviceRequestId, array $params = [], array $options = []): SureformationObject
    {
        return $this->post('service-requests/'.self::id($serviceRequestId).'/submit', $params, $options);
    }
}
