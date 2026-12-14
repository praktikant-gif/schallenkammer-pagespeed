<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;

interface DoubleOptInService
{
    /**
     * @param int $storeId
     * @param bool $value
     * @throws QueryFilterInvalidParamException
     */
    public function saveDoubleOptIn(int $storeId, bool $value): void;

    /**
     * @param int $storeId
     * @return bool
     * @throws QueryFilterInvalidParamException
     */
    public function isDoubleOptInTurnedOn(int $storeId): bool;
}
