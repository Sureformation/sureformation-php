<?php

declare(strict_types=1);

namespace Sureformation\Service;

use Sureformation\SureformationObject;

/**
 * Company name availability (and restricted words) before you create a formation.
 */
final class NameCheckService extends AbstractService
{
    public function check(string $market, string $name, array $options = []): SureformationObject
    {
        return $this->get('name-check', ['market' => $market, 'name' => $name], $options);
    }
}
