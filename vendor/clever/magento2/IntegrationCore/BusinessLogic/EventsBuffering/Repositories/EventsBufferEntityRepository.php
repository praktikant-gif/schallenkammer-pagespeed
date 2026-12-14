<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Repositories;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\ORM\Interfaces\ConditionallyDeletes;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Interfaces\RepositoryInterface;

/**
 * Interface EventsBufferEntityRepository
 *
 * @package CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Repositories
 */
interface EventsBufferEntityRepository extends RepositoryInterface, ConditionallyDeletes
{
}
