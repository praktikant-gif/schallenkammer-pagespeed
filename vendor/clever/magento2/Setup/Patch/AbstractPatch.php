<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch;

use CleverReach\CleverReachIntegration\Services\BusinessLogic\InitService;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\PatchVersionInterface;

abstract class AbstractPatch implements PatchVersionInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    protected $moduleDataSetup;

    /**
     * @var InitService
     */
    protected $initService;

    /**
     * @var DatabaseHandler
     */
    protected $databaseHandler;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param InitService $initService
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        InitService $initService
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->initService = $initService;
        $this->databaseHandler = new DatabaseHandler($this->moduleDataSetup);
    }
}
