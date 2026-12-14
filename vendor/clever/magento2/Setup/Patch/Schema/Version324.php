<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Schema;

use CleverReach\CleverReachIntegration\Setup\Patch\AbstractPatch;
use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;

class Version324 extends AbstractPatch implements SchemaPatchInterface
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
     * @return $this|Version324
     */
    public function apply(): Version324
    {
        $this->moduleDataSetup->getConnection()->startSetup();

        $connection = $this->moduleDataSetup->getConnection();
        $connection->modifyColumn(
            $this->moduleDataSetup->getTable('cleverreach_entity'),
            'data',
            [
                'type' => Table::TYPE_TEXT,
                'length' => '4G',
                'nullable' => true,
                'default' => '',
            ]
        );

        $this->moduleDataSetup->getConnection()->endSetup();

        return $this;
    }

    /**
     * @return string
     */
    public static function getVersion(): string
    {
        return '3.2.4';
    }
}
