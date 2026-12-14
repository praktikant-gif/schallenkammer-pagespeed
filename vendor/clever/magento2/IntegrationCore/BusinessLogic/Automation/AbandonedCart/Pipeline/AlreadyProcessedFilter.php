<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Pipeline;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartTrigger;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartTriggeredLog;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Exceptions\FailedToPassFilterException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigurationManager;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\Operators;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\RepositoryRegistry;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;

class AlreadyProcessedFilter extends Filter
{
    /**
     * Checks whether trigger can pass the filter.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\DTO\AbandonedCartTrigger $trigger
     *
     * @return void
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Automation\AbandonedCart\Exceptions\FailedToPassFilterException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException
     */
    public function pass(AbandonedCartTrigger $trigger)
    {
        $query = new QueryFilter();
        $query->where('cartId', Operators::EQUALS, $trigger->getCartId());
        $query->where('context', Operators::EQUALS, $this->getConfigManager()->getContext());
        $log = $this->getLogRepository()->selectOne($query);
        if ($log !== null) {
            throw new FailedToPassFilterException("Cart [{$trigger->getCartId()}] has already been triggered.");
        }
    }

    /**
     * Retrieves log repository.
     *
     * @return \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Interfaces\RepositoryInterface
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException
     */
    private function getLogRepository()
    {
        return RepositoryRegistry::getRepository(AbandonedCartTriggeredLog::getClassName());
    }

    /**
     * Retrieves configuration manager.
     *
     * @return ConfigurationManager
     */
    private function getConfigManager()
    {
        /** @var ConfigurationManager $configurationManager */
        $configurationManager = ServiceRegister::getService(ConfigurationManager::CLASS_NAME);

        return $configurationManager;
    }
}
