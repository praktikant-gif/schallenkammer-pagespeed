<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\GroupService as BaseGroupService;

/**
 * Class GroupService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class GroupService extends BaseGroupService
{
    /**
     * Retrieves integration specific group name.
     *
     * @return string Integration provided group name.
     */
    public function getName(): string
    {
        return $this->getDefaultName();
    }

    /**
     * Retrieves integration specific blacklisted emails suffix.
     *
     * @return string Blacklisted emails suffix.
     */
    public function getBlacklistedEmailsSuffix(): string
    {
        return '-' . $this->getConfigurationService()->getIntegrationName();
    }

    /**
     * Retrieves integration specific group name.
     *
     * @return string Integration provided group name.
     */
    public function getDefaultName(): string
    {
        return $this->getConfigurationService()->getIntegrationName();
    }
}
