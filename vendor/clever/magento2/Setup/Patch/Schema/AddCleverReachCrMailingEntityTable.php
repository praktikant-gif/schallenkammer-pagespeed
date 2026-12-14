<?php

namespace CleverReach\CleverReachIntegration\Setup\Patch\Schema;

use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

/**
 * Class AddCleverReachCrMailingEntityTable
 *
 * @package CleverReach\CleverReachIntegration\Setup\Patch\Schema
 */
class AddCleverReachCrMailingEntityTable implements SchemaPatchInterface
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

    /**
     * @inheritDoc
     */
    public static function getDependencies(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function getAliases(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function apply()
    {
        $this->schemaSetup->startSetup();
        $connection = $this->schemaSetup->getConnection();

        $tableName = $this->schemaSetup->getTable('cleverreach_cr_mailing_entity');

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
                    'order_id',
                    Table::TYPE_INTEGER,
                    null,
                    ['nullable' => false],
                    'Order Id'
                )
                ->addColumn(
                    'cr_mailing',
                    Table::TYPE_TEXT,
                    255,
                    ['nullable' => false],
                    'Cr Mailing'
                )
                ->setComment('Cleverreach Cr Mailing Entity Table');

            $table->addIndex('cr_order_id_index', ['order_id']);

            $connection->createTable($table);
        }

        $this->schemaSetup->endSetup();

        return $this;
    }
}
