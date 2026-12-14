<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Request\DynamicContentRequest;

/**
 * Interface DynamicContentHandler
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\Contracts
 */
interface DynamicContentHandler
{
    /**
     * Handles request to the dynamic content endpoint
     *
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Request\DynamicContentRequest $request
     *
     * @return mixed[]
     */
    public function handle(DynamicContentRequest $request);
}
