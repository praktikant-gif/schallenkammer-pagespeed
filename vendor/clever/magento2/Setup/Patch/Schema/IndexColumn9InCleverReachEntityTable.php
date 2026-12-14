<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Schema;

use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

class IndexColumn9InCleverReachEntityTable implements SchemaPatchInterface, PatchRevertableInterface
{
    /** @var SchemaSetupInterface  */
    private $schemaSetup;

    public function __construct(SchemaSetupInterface $schemaSetup)
    {
        $this->schemaSetup = $schemaSetup;
    }

    /**
     * @return $this
     */
    public function apply(): IndexColumn9InCleverReachEntityTable
    {
        $this->schemaSetup->startSetup();
        $connection = $this->schemaSetup->getConnection();

        $table = $this->schemaSetup->getTable('cleverreach_entity');

        if ($connection->isTableExists($table)) {
            $connection->addIndex(
                $table,
                $this->schemaSetup->getIdxName($table, ['index_9']),
                ['index_9']
            );

            $connection->addIndex(
                $table,
                $this->schemaSetup->getIdxName($table, ['index_3', 'index_9']),
                ['index_3', 'index_9']
            );
        }

        $this->schemaSetup->endSetup();

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }

    public function revert()
    {
    }
}
