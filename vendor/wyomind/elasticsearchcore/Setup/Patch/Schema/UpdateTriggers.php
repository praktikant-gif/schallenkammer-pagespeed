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

class UpdateTriggers implements SchemaPatchInterface, PatchRevertableInterface
{
    protected $schemaSetup;
    protected $triggerFactory;

    const version = '8.1.6';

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



        $query = "SHOW COLUMNS FROM " . $setup->getTable('catalog_category_entity') . " LIKE 'row_id'";
        $result = $connection->fetchAll($query);
        $entityId = 'entity_id';
        if (count($result)) {
            $entityId = 'row_id';
        }

        $clTableName = $setup->getTable('wyomind_elasticsearchcore_cl');

        $triggers = [
            // source item (MSI)
            [
                'events' => [Trigger::EVENT_DELETE],
                'time' => Trigger::TIME_BEFORE,
                'tables' => ['inventory_source_item'],
                'statement' =>
                    "SELECT distinct(entity_id) into @entity_id FROM " . $this->schemaSetup->getTable('catalog_product_entity') . " WHERE OLD.sku = sku;
                     INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null,'product',#EVENT#, @entity_id,now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;"
            ],
            [
                'events' => [Trigger::EVENT_UPDATE, Trigger::EVENT_INSERT],
                'time' => Trigger::TIME_AFTER,
                'tables' => ['inventory_source_item'],
                'statement' =>
                    "SELECT distinct(entity_id) into @entity_id FROM " . $this->schemaSetup->getTable('catalog_product_entity') . " WHERE NEW.sku = sku;
                     INSERT INTO " . $clTableName . "(id,entity_type,event,entity_id,created_at,comment) VALUES(null,'product',#EVENT#,@entity_id,now(),#COMMENT#)
                     ON DUPLICATE KEY UPDATE created_at=now()/*, comment=concat(comment,',',#COMMENT#)*/;"
            ]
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
