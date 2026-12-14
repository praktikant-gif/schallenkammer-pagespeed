<?php
/*
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Setup\Patch\Schema;

use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\DB\Ddl\Trigger;
use Magento\Framework\DB\Ddl\TriggerFactory;
use Magento\Framework\Module\ModuleResource;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Magento\Framework\Setup\SchemaSetupInterface;

class CreateChangelogTable implements SchemaPatchInterface, PatchRevertableInterface
{
    protected $schemaSetup;
    protected $triggerFactory;

    const version = '6.0.0';

    protected $dbVersion = 0;

    /**
     * @param SchemaSetupInterface $schemaSetup
     */
    public function __construct(
        SchemaSetupInterface $schemaSetup,
        TriggerFactory       $triggerFactory,
        ModuleResource       $moduleResource
    ) {

        $this->schemaSetup = $schemaSetup;
        $this->triggerFactory = $triggerFactory;
        $this->dbVersion = $moduleResource->getDbVersion("Wyomind_ElasticsearchCore");
    }


    /**
     * @return string[]
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @return string[]
     */
    public function getAliases()
    {
        return [];
    }

    /**
     * @return $this
     */
    public function apply()
    {

        $this->schemaSetup->getConnection()->startSetup();
        $setup = $this->schemaSetup;

        $connection = $setup->getconnection();


        $table = $connection
            ->newTable($setup->getTable('wyomind_elasticsearchcore_index'))
            ->addColumn(
                'id',
                Table::TYPE_INTEGER,
                11,
                ['primary' => true, 'identity' => true, 'unsigned' => true, 'nullable' => false]
            )
            ->addColumn(
                'indexer_id',
                Table::TYPE_TEXT,
                null,
                ['nullable' => true, 'default' => null]
            )
            ->addColumn(
                'update_mode',
                Table::TYPE_TEXT,
                null,
                ['nullable' => true, 'default' => null]
            )
            ->addColumn(
                'reindexed',
                Table::TYPE_SMALLINT,
                1,
                ['nullable' => false, 'default' => 1]
            )
            ->addColumn(
                'last_index_date',
                Table::TYPE_TIMESTAMP,
                null,
                [
                    'nullable' => false,
                    'default' => Table::TIMESTAMP_INIT_UPDATE
                ]
            )->addColumn(
                'status',
                Table::TYPE_INTEGER,
                11,
                ['nullable' => false, 'default' => 99, "comment" => 'Status of the indexer']
            );

        $connection->createTable($table);


        $clTableName = $setup->getTable('wyomind_elasticsearchcore_cl');


        $clTable = $connection
            ->newTable($clTableName)
            ->addColumn(
                'id',
                Table::TYPE_INTEGER,
                255,
                ['identity' => true, 'unsigned' => true, 'nullable' => false, 'primary' => true],
                'Row id'
            )
            ->addColumn(
                'entity_id',
                Table::TYPE_INTEGER,
                11,
                ['identity' => false, 'unsigned' => true, 'nullable' => false, 'primary' => false],
                'Product sku'
            )
            ->addColumn(
                'entity_type',
                Table::TYPE_TEXT,
                64,
                ['identity' => false, 'unsigned' => false, 'nullable' => false, 'primary' => false],
                'Product sku'
            )
            ->addColumn(
                'event',
                Table::TYPE_TEXT,
                64,
                ['identity' => false, 'unsigned' => false, 'nullable' => false, 'primary' => false],
                'Event'
            )
            ->addColumn(
                'created_at',
                Table::TYPE_DATETIME,
                null,
                ['identity' => false, 'unsigned' => true, 'nullable' => true, 'default' => null, 'primary' => false],
                'Row creation datetime'
            )
            ->addColumn(
                'comment',
                Table::TYPE_TEXT,
                4000,
                ['identity' => false, 'unsigned' => true, 'nullable' => true, 'default' => null, 'primary' => false],
                'Comment'
            )
            ->addIndex(
                $setup->getIdxName(
                    $clTableName,
                    [$clTableName . '_unique_key'],
                    AdapterInterface::INDEX_TYPE_UNIQUE
                ),
                ['entity_type', 'entity_id', 'event'],
                ['type' => AdapterInterface::INDEX_TYPE_UNIQUE]
            )
            ->setComment('Wyomind Elasticsearch ChangeLog table');


        $connection->createTable($clTable);

        $query = "SHOW COLUMNS FROM " . $setup->getTable('catalog_category_entity') . " LIKE 'row_id'";
        $result = $connection->fetchAll($query);
        $entityId = 'entity_id';
        if (count($result)) {
            $entityId = 'row_id';
        }

        $clTableName = $setup->getTable('wyomind_elasticsearchcore_cl');

        $triggers = [
            // category
            [
                // delete => observer to remove the category from ELS ?
                'events' => [Trigger::EVENT_DELETE],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['catalog_category_entity'],
                'data' => ['type' => 'category', 'entity_id' => '#FROM#.entity_id', 'event' => 'delete']
            ],
            [
                // delete => observer to remove the category from ELS ?
                'events' => [Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['catalog_category_entity'],
                'data' => ['type' => 'category', 'entity_id' => '#FROM#.entity_id']
            ],
            // category attributes
            [
                'events' => [Trigger::EVENT_DELETE, Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => [
                    'catalog_category_entity_int',
                    'catalog_category_entity_datetime',
                    'catalog_category_entity_decimal',
                    'catalog_category_entity_text',
                    'catalog_category_entity_varchar'
                ],
                'data' => ['type' => 'category', 'entity_id' => '#FROM#.' . $entityId]
            ],
            // product/category associations
            [
                'events' => [Trigger::EVENT_DELETE, Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['catalog_category_product'],
                'statement' =>
                    "INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null, 'product',#EVENT#, #FROM#.product_id, now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;
                     INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null, 'category',#EVENT#, #FROM#.category_id, now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;"
            ],
            // bundle product selection
            [
                'events' => [Trigger::EVENT_DELETE, Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['catalog_product_bundle_selection'],
                'statement' =>
                    "INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null, 'product',#EVENT#, #FROM#.parent_product_id, now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;
                     INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null, 'product',#EVENT#, #FROM#.product_id, now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;"
            ],
            // product
            [
                // delete => observer to remove the product from ELS ?
                'events' => [Trigger::EVENT_DELETE],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['catalog_product_entity'],
                'data' => ['type' => 'product', 'entity_id' => '#FROM#.entity_id', 'event' => 'delete']
            ],
            [
                // delete => observer to remove the product from ELS ?
                'events' => [Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['catalog_product_entity'],
                'data' => ['type' => 'product', 'entity_id' => '#FROM#.entity_id']
            ],
            // product attributes
            [
                'events' => [Trigger::EVENT_DELETE, Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => [
                    'catalog_product_entity_int',
                    'catalog_product_entity_datetime',
                    'catalog_product_entity_decimal',
                    'catalog_product_entity_text',
                    'catalog_product_entity_varchar',
                    'catalog_product_entity_tier_price'
                ],
                'data' => ['type' => 'product', 'entity_id' => '#FROM#.' . $entityId]
            ],
            // product link
            [
                'events' => [Trigger::EVENT_DELETE, Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['catalog_product_super_link'],
                'statement' =>
                    "INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null, 'product', #EVENT#, #FROM#.parent_id, now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;
                     INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null, 'product', #EVENT#, #FROM#.product_id, now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;"
            ],
            // stock item
            [
                'events' => [Trigger::EVENT_DELETE, Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['cataloginventory_stock_item'],
                'data' => ['type' => 'product', 'entity_id' => '#FROM#.product_id']
            ],
            // source item (MSI)
            [
                'events' => [Trigger::EVENT_DELETE],
                'time' => Trigger::TIME_BEFORE,
                'tables' => ['inventory_source_item'],
                'statement' =>
                    "SELECT entity_id into @entity_id FROM " . $this->schemaSetup->getTable('catalog_product_entity') . " WHERE OLD.sku = sku;
                     INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null,'product',#EVENT#, @entity_id,now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;"
            ],
            [
                'events' => [Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['inventory_source_item'],
                'statement' =>
                    "SELECT entity_id into @entity_id FROM " . $this->schemaSetup->getTable('catalog_product_entity') . " WHERE NEW.sku = sku;
                     INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null,'product',#EVENT#,@entity_id,now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;"
            ],
            // review
            [
                'events' => [Trigger::EVENT_DELETE, Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['review'],
                'statement' =>
                    "IF (#FROM#.entity_id = 1 AND #FROM#.status_id = 1) THEN 
                       INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null,'product',#EVENT#,#FROM#.entity_pk_value,now(),#COMMENT#)
                       ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;
                     END IF"
            ],
            // cms
            [
                'events' => [Trigger::EVENT_DELETE],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['cms_page'],
                'data' => ['type' => 'cms', 'entity_id' => '#FROM#.page_id', 'event' => 'delete']
            ],
            [
                'events' => [Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['cms_page'],
                'data' => ['type' => 'cms', 'entity_id' => '#FROM#.page_id']
            ],
        ];

        $this->createTriggers($triggers, $this->schemaSetup, $this->schemaSetup->getConnection());

        return $this;
    }

    public function createTriggers($triggers, $setup, $connection)
    {


        $clTableName = $setup->getTable('wyomind_elasticsearchcore_cl');
        foreach ($triggers as $triggerData) {
            foreach ($triggerData['events'] as $event) {
                foreach ($triggerData['tables'] as $table) {
                    if (!$setup->tableExists($setup->getTable($table))) {
                        continue;
                    }
                    $trigger = $this->triggerFactory->create()
                        ->setName("trg_wmd_" . $table . "_" . strtolower($triggerData['time']) . '_' . strtolower($event))
                        ->setTime($triggerData['time'])
                        ->setEvent($event)
                        ->setTable($setup->getTable($table));
                    $comment = $table . "_" . strtolower($triggerData['time']) . '_' . strtolower($event);
                    if (!isset($triggerData['statement'])) {
                        $statement =
                            "INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) 
                             VALUES(null, '" . $triggerData['data']['type'] . "', #EVENT#," . $triggerData['data']['entity_id'] . ", now(), #COMMENT#)
                             ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#);*/";
                    } else {
                        $statement = $triggerData['statement'];
                    }

                    $statement = preg_replace("/#FROM#/", ($event == Trigger::EVENT_DELETE) ? "OLD" : "NEW", $statement);
                    $statement = preg_replace("/#EVENT#/", "'" . ($triggerData['data']['event'] ?? 'update') . "'", $statement);
                    $statement = preg_replace("/#COMMENT#/", "'" . $comment . "'", $statement);

                    $trigger->addStatement($statement);
                    $connection->dropTrigger($trigger->getName());
                    $connection->createTrigger($trigger);
                }
            }
        }
        $this->schemaSetup->getConnection()->endSetup();
    }

    /**
     * Rollback all changes, done by this patch
     *
     * @return void
     */
    public function revert()
    {
        return;
    }
}
