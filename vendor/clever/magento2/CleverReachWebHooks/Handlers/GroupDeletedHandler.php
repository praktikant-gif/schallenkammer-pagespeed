<?php

namespace CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers;

class GroupDeletedHandler extends Handler
{
    /**
     * @return void
     */
    public function execute(): void
    {
        $this->getUninstallService()->removeData();
    }
}
