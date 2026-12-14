<?php

namespace CleverReach\CleverReachIntegration\Setup;

use CleverReach\CleverReachIntegration\Services\BusinessLogic\InitService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Uninstall\UninstallService;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UninstallInterface;

/**
 * Class Uninstall
 *
 * @package CleverReach\CleverReachIntegration\Setup
 */
class Uninstall implements UninstallInterface
{
    /**
     * @var UninstallService
     */
    private $uninstallService;

    /**
     * @var InitService
     */
    private $initService;

    /**
     * Uninstall constructor.
     *
     * @param InitService $initService
     * @param UninstallService $uninstallService
     */
    public function __construct(
        InitService $initService,
        UninstallService $uninstallService
    ) {
        $this->uninstallService = $uninstallService;
        $this->initService = $initService;
    }

    /**
     * Invoked when remove-data flag is set during module uninstall.
     *
     * @param SchemaSetupInterface $setup
     * @param ModuleContextInterface $context
     */
    public function uninstall(SchemaSetupInterface $setup, ModuleContextInterface $context): void
    {
        /** @var ModuleDataSetupInterface $installer */
        $installer = $setup->startSetup();
        $this->initService->init();

        $this->uninstallService->removeData();

        $databaseHandler = new DatabaseHandler($installer);
        $databaseHandler->dropCleverreachEntity();

        $installer->endSetup();
    }
}
