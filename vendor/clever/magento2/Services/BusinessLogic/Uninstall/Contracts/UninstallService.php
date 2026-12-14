<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Uninstall\Contracts;

interface UninstallService
{
    /**
     * Removes all plugin data.
     */
    public function removeData(): void;
}
