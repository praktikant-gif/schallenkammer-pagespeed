<?php

namespace CleverReach\CleverReachIntegration\Setup;

use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\DynamicContentService;
use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\SetupInterface;
use Zend_Db_Exception;

/**
 * Class DatabaseHandler
 *
 * @package CleverReach\CleverReachIntegration\Setup
 */
class DatabaseHandler
{
    /**
     * @var SetupInterface
     */
    private $installer;

    /**
     * @var ConfigService
     */
    public $configService;

    /**
     * @var DynamicContentService
     */
    public $dynamicContentService;

    public function __construct(
        SetupInterface $installer
    ) {
        $this->installer = $installer;
    }

    /**
     * Drops plugin database tables
     */
    public function dropOldTables(): void
    {
        $this->dropTable('cleverreach_config');
        $this->dropTable('cleverreach_process');
        $this->dropTable('cleverreach_queue');
    }

    /**
     * Drops plugin entity table
     */
    public function dropCleverreachEntity(): void
    {
        $this->dropTable('cleverreach_entity');
        $this->dropTable('cleverreach_automation');
        $this->dropTable('cleverreach_archived_entity');
        $this->dropTable('cleverreach_data_resources_entity');
        $this->dropTable('cleverreach_events_buffer_entity');
        $this->dropTable('cleverreach_cr_mailing_entity');
        $this->dropTable('cleverreach_buffer_config_entity');
    }

    /**
     * Creates Process table.
     *
     * @throws Zend_Db_Exception
     */
    public function createAutomationEntityTable(): void
    {
        $processTable = $this->installer->getTable('cleverreach_automation');

        if (!$this->installer->getConnection()->isTableExists($processTable)) {
            $table = $this->installer->getConnection()
                ->newTable($this->installer->getTable('cleverreach_automation'))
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
                );

            $table->addIndex('type', ['type']);
            $table->addIndex('index_1', ['index_1']); //automationId, storeId
            $table->addIndex('index_2', ['index_2']); //email, condition
            $table->addIndex('index_3', ['index_3']); // cartId
            $table->addIndex('index_4', ['index_4']); // groupId
            $this->installer->getConnection()->createTable($table);
        }
    }

    /**
     * @param string $tableName
     *
     * @return void
     */
    private function dropTable(string $tableName): void
    {
        $tableInstance = $this->installer->getTable($tableName);
        if ($this->installer->getConnection()->isTableExists($tableInstance)) {
            $this->installer->getConnection()->dropTable($tableName);
        }
    }

    /**
     * @param mixed $key
     *
     * @return mixed|null
     */
    public function getConfigValue($key)
    {
        $connection = $this->installer->getConnection();
        $configTable = $this->installer->getTable('cleverreach_config');

        $query = $connection->select()
            ->from($configTable)
            ->where(
                'configKey = ?',
                $key
            );
        $row = $connection->fetchRow($query);

        if (empty($row)) {
            return null;
        }

        return $row['configValue'];
    }
}
