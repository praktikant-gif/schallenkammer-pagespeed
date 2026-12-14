<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Schema;

use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

class AddCleverReachBufferConfigEntityTable implements SchemaPatchInterface
{
    /** @var SchemaSetupInterface */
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
     * @return $this|AddCleverReachBufferConfigEntityTable
     *
     * @throws \Zend_Db_Exception
     */
    public function apply(): AddCleverReachBufferConfigEntityTable
    {
        $this->schemaSetup->startSetup();
        $connection = $this->schemaSetup->getConnection();

        $tableName = $this->schemaSetup->getTable('cleverreach_buffer_config_entity');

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
                    'context',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => true],
                    'Context'
                )
                ->addColumn(
                    'interval_type',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => false],
                    'Interval type'
                )
                ->addColumn(
                    'interval_time',
                    Table::TYPE_INTEGER,
                    null,
                    ['nullable' => false],
                    'Interval time'
                )
                ->addColumn(
                    'next_run',
                    Table::TYPE_INTEGER,
                    null,
                    ['nullable' => false],
                    'Next run'
                )
                ->addColumn(
                    'has_events',
                    Table::TYPE_BOOLEAN,
                    null,
                    ['nullable' => false],
                    'Has events'
                )
                ->setComment('Cleverreach Buffer Config Entity Table');

            $connection->createTable($table);
        }

        $this->schemaSetup->endSetup();

        return $this;
    }
}
