<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Schema;

use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

class AddCleverReachEventsBufferEntityTable implements SchemaPatchInterface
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

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }

    /**
     * @return $this|AddCleverReachEventsBufferEntityTable
     *
     * @throws \Zend_Db_Exception
     */
    public function apply(): AddCleverReachEventsBufferEntityTable
    {
        $this->schemaSetup->startSetup();
        $connection = $this->schemaSetup->getConnection();

        $tableName = $this->schemaSetup->getTable('cleverreach_events_buffer_entity');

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
                    'data',
                    Table::TYPE_TEXT,
                    '4G',
                    ['nullable' => true],
                    'Data'
                )->setComment('Cleverreach Events Buffer Entity Table');

            $table->addIndex('index_1_index_2', ['index_1', 'index_2']);

            $connection->createTable($table);
        }

        $this->schemaSetup->endSetup();

        return $this;
    }
}
