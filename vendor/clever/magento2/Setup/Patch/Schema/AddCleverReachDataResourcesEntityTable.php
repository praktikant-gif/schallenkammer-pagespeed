<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Schema;

use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\DB\Ddl\Table;

class AddCleverReachDataResourcesEntityTable implements SchemaPatchInterface
{
    /** @var SchemaSetupInterface  */
    private $schemaSetup;

    /**
     * @param SchemaSetupInterface $schemaSetup
     */
    public function __construct(SchemaSetupInterface $schemaSetup)
    {
        $this->schemaSetup = $schemaSetup;
    }

    /**
     * @return $this|AddCleverReachDataResourcesEntityTable
     *
     * @throws \Zend_Db_Exception
     */
    public function apply(): AddCleverReachDataResourcesEntityTable
    {
        $this->schemaSetup->startSetup();
        $connection = $this->schemaSetup->getConnection();

        $tableName = $this->schemaSetup->getTable('cleverreach_data_resources_entity');

        if (!$connection->isTableExists($tableName)) {
            $table = $connection->newTable($tableName)
                ->addColumn(
                    'id',
                    Table::TYPE_INTEGER,
                    null,
                    ['identity' => true, 'unsigned' => true, 'nullable' => false, 'primary' => true, 'auto_increment' => true],
                    'Id'
                )
                ->addColumn(
                    'type',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => false],
                    'Type'
                )
                ->addColumn(
                    'index_1',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index1'
                )
                ->addColumn(
                    'index_2',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index2'
                )
                ->addColumn(
                    'index_3',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index3'
                )
                ->addColumn(
                    'index_4',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index4'
                )
                ->addColumn(
                    'data',
                    Table::TYPE_TEXT,
                    '4G',
                    ['nullable' => true],
                    'Data'
                )->setComment('Cleverreach Data Resources Entity Table');

            $table->addIndex('type_index1', ['type', 'index_1']);

            $connection->createTable($table);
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
}
