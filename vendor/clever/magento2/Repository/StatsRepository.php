<?php

namespace CleverReach\CleverReachIntegration\Repository;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\ORM\Interfaces\ConditionallyDeletes;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\QueryFilter\QueryFilter;
use Magento\Framework\Exception\LocalizedException;

class StatsRepository extends DataResourcesRepository implements ConditionallyDeletes
{
    /**
     * @param QueryFilter|null $queryFilter
     *
     * @throws QueryFilterInvalidParamException
     * @throws LocalizedException
     */
    public function deleteWhere(QueryFilter $queryFilter = null): void
    {
        $this->resourceEntity->deleteWhere($queryFilter, new $this->entityClass());
    }
}
