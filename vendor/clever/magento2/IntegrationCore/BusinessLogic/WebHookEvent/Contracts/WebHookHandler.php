<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\WebHook;

/**
 * Interface WebHookHandler
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Contracts
 */
interface WebHookHandler
{
    /**
     * Handles the web hook.
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\DTO\WebHook $hook
     *
     * @return void
     *
     * @throws \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Exceptions\UnableToHandleWebHookException
     */
    public function handle(WebHook $hook);
}
