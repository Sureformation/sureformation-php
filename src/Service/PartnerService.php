<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\SureformationObject;

/**
 * The partner and key behind the request: handy to check a key works, its environment, markets and scopes.
 */
final class PartnerService extends AbstractService
{
    public function retrieve(array $options = []): SureformationObject
    {
        return $this->get('partner', [], $options);
    }
}
