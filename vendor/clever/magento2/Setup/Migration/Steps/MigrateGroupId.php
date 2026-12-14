<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\GroupService as BaseGroupService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;

/**
 * Class MigrateGroupId
 *
 * @package CleverReach\CleverReachIntegration\Setup\Migration\Steps
 */
class MigrateGroupId extends Step
{
    /**
     * Migrate group id.
     *
     * @param DatabaseHandler $db
     */
    public function execute(DatabaseHandler $db): void
    {
        $groupId = $db->getConfigValue('CLEVERREACH_INTEGRATION_ID');

        if (!$groupId) {
            return;
        }

        $this->getGroupService()->setId($groupId);
    }

    /**
     * @return BaseGroupService
     */
    private function getGroupService(): BaseGroupService
    {
        /** @var BaseGroupService $groupService */
        $groupService = ServiceRegister::getService(BaseGroupService::CLASS_NAME);

        return $groupService;
    }
}
