<?php

namespace Wyomind\ElasticsearchCore\Setup\Patch\Data;

use Magento\Catalog\Api\Data\CategoryAttributeInterface;
use Magento\Catalog\Api\Data\ProductAttributeInterface;
use Magento\Framework\Module\ModuleResource;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Wyomind\ElasticsearchCore\Helper\Config;
use Magento\Eav\Setup\EavSetupFactory;

class UpgradeAttributeEntitiesConfiguration implements DataPatchInterface, PatchRevertableInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    protected $moduleDataSetup;
    protected $eavSetupFactory;


    const version = '5.0.0';
    protected $dataVersion = 0;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        EavSetupFactory          $eavSetupFactory,
        ModuleResource           $moduleResource
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->eavSetupFactory = $eavSetupFactory;
        $this->dataVersion = $moduleResource->getDataVersion("Wyomind_ElasticsearchCore");
    }

    /**
     * @return string[]
     */
    public static function getDependencies()
    {
        return [
            Install::class,
            UpgradeAttributeElasticsearchcoreIgnore::class,
            UpgradeIndexSettings::class
        ];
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
        if (version_compare($this->dataVersion, self::version) >= 0) {
            $this->moduleDataSetup->getConnection()->startSetup();


            $setup = $this->moduleDataSetup;

            $requests = [];
            $coreConfigData = $setup->getTable('core_config_data');
            $eavAttribute = $setup->getTable('eav_attribute');
            $eavEntityType = $setup->getTable('eav_entity_type');

            // update module configuration paths
            $config = [
                Config::XML_PATH_CORE_QUERY_OPERATOR => 'wyomind_elasticsearchcore/configuration/query_operator',
                Config::XML_PATH_CORE_ENABLE_FUZZY_QUERY => 'wyomind_elasticsearchcore/configuration/enable_fuzzy_query',
                Config::XML_PATH_CORE_FUZZY_QUERY_MODE => 'wyomind_elasticsearchcore/configuration/fuzzy_query_mode',
                Config::XML_PATH_CORE_ENABLE_PRODUCT_WEIGHT => 'wyomind_elasticsearchcore/configuration/enable_product_weight',
                Config::XML_PATH_CORE_INDEX_PREFIX => 'wyomind_elasticsearchcore/configuration/index_prefix',
                Config::XML_PATH_CORE_INDEX_SETTINGS => 'wyomind_elasticsearchcore/configuration/index_settings',
                Config::XML_PATH_CORE_SAFE_REINDEX => 'wyomind_elasticsearchcore/configuration/safe_reindex',
                Config::XML_PATH_CORE_ENABLE_PUB_FOLDER => 'wyomind_elasticsearchcore/configuration/enable_pub_folder'
            ];
            foreach ($config as $newKey => $oldKey) {
                $requests[] = 'UPDATE IGNORE ' . $coreConfigData . ' SET `path`="' . $newKey . '" WHERE `path`="' . $oldKey . '";';
            }

            // update the weight config (=> boost)
            $newValue = 'REPLACE(value,\'"w":\',\'"boost":\')';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=' . $newValue . ' WHERE `path` like "wyomind_elasticsearchcore/types/product/attributes";';
            $newValue = 'REPLACE(value,\'"b":\',\'"boost":"1","b":\')';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=' . $newValue . ' WHERE `path` like "wyomind_elasticsearchcore/types/category/attributes";';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=' . $newValue . ' WHERE `path` like "wyomind_elasticsearchcore/types/cms/attributes";';

            // update the attributes configuration (duplicate the indexation flag into the search flag for the intialisation)
            $newValue = 'REPLACE(REPLACE(REPLACE(REPLACE(value,\'"c":0\',\'"ci":"0","cs":"0"\'),\'"c":"0"\',\'"ci":"0","cs":"0"\'),\'"c":1\',\'"ci":"1","cs":"1"\'),\'"c":"1"\',\'"ci":"1","cs":"1"\')';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=' . $newValue . ' WHERE `path` like "wyomind_elasticsearchcore/types/%/attributes";';


            // report fuzzy settings at the attributes scope
            // update analyzers settings at the attributes scope (all automatic by default)
            // update prefix/suffix values
            $fuzzyQuery = Config::XML_PATH_CORE_ENABLE_FUZZY_QUERY;
            $newValue = <<<REQUEST
                REPLACE(
                value,
                '"ci"',
                concat('"analyzer":"automatic","prefix":"3","suffix":"0","fuzzy":"',
                       ifnull(
                            (SELECT value 
                            FROM $coreConfigData ccd 
                            WHERE ccd.path = '$fuzzyQuery' 
                            AND ccd.scope =  $coreConfigData.scope 
                            AND ccd.scope_id = $coreConfigData.scope_id),
                            "AUTO"
                        ), '","ci"')
REQUEST;

            $requests[] = <<<REQUEST
                CREATE TEMPORARY table core_config_data_tmp(config_id int(11), value TEXT) AS (select config_id, $newValue AS value 
                FROM $coreConfigData WHERE `path` LIKE "wyomind_elasticsearchcore/types/%/attributes")
REQUEST;

            $requests[] = <<<REQUEST
                UPDATE $coreConfigData SET `value`=(SELECT value from core_config_data_tmp tmp WHERE tmp.config_id = $coreConfigData.config_id)
                WHERE `path` like "wyomind_elasticsearchcore/types/%/attributes"
                AND value not like "%fuzzy%" AND value not like '%"fu":"%';
REQUEST;

            //$requests[] = 'DROP TABLE core_config_data_tmp;';


            // add the frontend input type the attributes
            $types = [
                'product' => '(SELECT entity_type_id from ' . $eavEntityType . ' where entity_type_code=\'' . ProductAttributeInterface::ENTITY_TYPE_CODE . '\')',
                'category' => '(SELECT entity_type_id from ' . $eavEntityType . ' where entity_type_code=\'' . CategoryAttributeInterface::ENTITY_TYPE_CODE . '\')'
            ];

            foreach ($types as $type => $select) {
                $requests[] = <<<REQUEST
                    CREATE TEMPORARY TABLE core_config_data_{$type}_tmp(config_id int(11), value TEXT) AS (SELECT config_id, 
                    (SELECT json_merge_patch(mccd.value,concat('{',GROUP_CONCAT(concat('"',attribute_code,'":{"f":"',frontend_input,'"}')),'}'))
                     FROM $eavAttribute 
                     WHERE FIND_IN_SET(attribute_code,REPLACE(REPLACE(REPLACE(REPLACE(JSON_KEYS(mccd.value),', ',','),'"',''),']',''),'[',''))
                                AND entity_type_id=$select
                    ) AS value
                    FROM $coreConfigData mccd
                    WHERE `path` LIKE "wyomind_elasticsearchcore/types/$type/attributes")
REQUEST;
                $requests[] = 'UPDATE ' . $coreConfigData . ' 
                SET value=(select ccdt.value from core_config_data_'.$type.'_tmp ccdt where ccdt.config_id=' . $coreConfigData . '.config_id) 
                WHERE `path` like "wyomind_elasticsearchcore/types/' . $type . '/attributes"';

                // $requests[] = 'DROP TABLE core_config_data_tmp;';
            }

            $newValue = 'REPLACE(value,\'"b"\',\'"f":"text","b"\')';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=' . $newValue . ' WHERE `path` like "wyomind_elasticsearchcore/types/cms/attributes";';

            // execute all update queries
            foreach ($requests as $request) {
                try {
                    $setup->getConnection()->query($request);
                } catch (\Exception $e) {
                }
            }


            $this->moduleDataSetup->getConnection()->endSetup();
        }
    }


    /**
     * @return void
     */
    public function revert()
    {
        return;
    }
}
