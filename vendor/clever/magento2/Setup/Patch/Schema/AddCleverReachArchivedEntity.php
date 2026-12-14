<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Schema;

use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\DB\Ddl\Table;

class AddCleverReachArchivedEntity implements SchemaPatchInterface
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
     * @return $this|AddCleverReachArchivedEntity
     *
     * @throws \Zend_Db_Exception
     */
    public function apply(): AddCleverReachArchivedEntity
    {
        $this->schemaSetup->startSetup();
        $connection = $this->schemaSetup->getConnection();

        $tableName = $this->schemaSetup->getTable('cleverreach_archived_entity');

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
                    'index_5',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index5'
                )
                ->addColumn(
                    'index_6',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index6'
                )
                ->addColumn(
                    'index_7',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index7'
                )
                ->addColumn(
                    'index_8',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index8'
                )
                ->addColumn(
                    'index_9',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index9'
                )
                ->addColumn(
                    'index_10',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Index10'
                )
                ->addColumn(
                    'data',
                    Table::TYPE_TEXT,
                    '4G',
                    ['nullable' => true],
                    'Data'
                )->setComment('Cleverreach Archived Entity Table');

            $table->addIndex('type', ['type']);
            $table->addIndex('index_1', ['index_1']);
            $table->addIndex('index_2', ['index_2']);
            $table->addIndex('index_3', ['index_3']);
            $table->addIndex('index_4', ['index_4']);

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
