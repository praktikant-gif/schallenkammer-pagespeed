<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Tasks\Contracts;

/**
 * Interface ExecutionContextAware
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Tasks\Contracts
 */
interface ExecutionContextAware
{
    /**
     * @param callable $provider
     *
     * @return mixed
     */
    public function setExecutionContextProvider(callable $provider);
}
