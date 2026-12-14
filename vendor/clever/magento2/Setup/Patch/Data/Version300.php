<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Data;

use CleverReach\CleverReachIntegration\Setup\Migration\Migrator;
use CleverReach\CleverReachIntegration\Setup\Patch\AbstractPatch;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class Version300 extends AbstractPatch implements DataPatchInterface
{
    /**
     * @return array|string[]
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @return array|string[]
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @return $this|Version300
     */
    public function apply(): Version300
    {
        $this->moduleDataSetup->getConnection()->startSetup();
        $this->initService->init();

        $migrator = new Migrator($this->databaseHandler);
        $migrator->migrate();

        //Drop old tables
        $this->databaseHandler->dropOldTables();
        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * @return string
     */
    public static function getVersion(): string
    {
        return '3.0.0';
    }
}
