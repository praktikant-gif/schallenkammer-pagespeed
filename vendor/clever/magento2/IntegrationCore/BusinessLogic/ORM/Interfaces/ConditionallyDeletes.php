<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\ORM\Interfaces;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter;

/**
 * Interface ConditionallyDeletes
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\ORM\Interfaces
 */
interface ConditionallyDeletes
{
    /**
     * @param \CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter|null $queryFilter
     *
     * @return void
     */
    public function deleteWhere(QueryFilter $queryFilter = null);
}
