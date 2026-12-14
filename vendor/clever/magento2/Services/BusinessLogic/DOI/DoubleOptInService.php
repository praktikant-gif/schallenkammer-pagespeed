<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigurationManager;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI\Contracts\DoubleOptInService as DoubleOptInServiceInterface;

/**
 * Class DoubleOptInService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI
 */
class DoubleOptInService implements DoubleOptInServiceInterface
{
    /**
     * @inheritDoc
     */
    public function saveDoubleOptIn(int $storeId, bool $value): void
    {
        ConfigurationManager::getInstance()->saveConfigValue('doubleOptIn_' . $storeId, $value);
    }

    /**
     * @inheritDoc
     *
     * @throws QueryFilterInvalidParamException
     */
    public function isDoubleOptInTurnedOn(int $storeId): bool
    {
        return ConfigurationManager::getInstance()->getConfigValue('doubleOptIn_' . $storeId, false);
    }
}
