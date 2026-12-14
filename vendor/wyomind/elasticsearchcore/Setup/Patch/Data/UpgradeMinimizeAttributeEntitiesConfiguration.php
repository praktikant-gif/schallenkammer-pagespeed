<?php

namespace Wyomind\ElasticsearchCore\Setup\Patch\Data;

use Magento\Framework\App\Cache\Frontend\Pool;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\State;
use Magento\Framework\Exception\InputException;
use Magento\Framework\Module\ModuleResource;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Magento\Store\Model\StoreManager;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Helper\JsonConfig;
use Magento\Eav\Setup\EavSetupFactory;

/**
 *
 */
class UpgradeMinimizeAttributeEntitiesConfiguration implements DataPatchInterface, PatchRevertableInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    protected $moduleDataSetup;
    /**
     * @var StoreManager
     */
    protected $storeManager;
    /**
     * @var JsonConfig
     */
    protected $jsonConfigHelper;
    /**
     * @var Config
     */
    protected $configHelper;
    /**
     * @var TypeListInterface
     */
    protected $cacheTypeList;
    /**
     * @var Pool
     */
    protected $cacheFrontendPool;
    /**
     * @var CacheInterface
     */
    protected $cacheManager;
    /**
     * @var State
     */
    protected $state;


    const version = '6.1.10';
    protected $dataVersion = 0;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        StoreManager             $storeManager,
        JsonConfig               $jsonConfigHelper,
        Config                   $configHelper,
        TypeListInterface        $cacheTypeList,
        Pool                     $cacheFrontendPool,
        CacheInterface           $cacheManager,
        State                    $state,
        ModuleResource           $moduleResource
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->storeManager = $storeManager;
        $this->jsonConfigHelper = $jsonConfigHelper;
        $this->configHelper = $configHelper;
        $this->cacheTypeList = $cacheTypeList;
        $this->cacheFrontendPool = $cacheFrontendPool;
        $this->cacheManager = $cacheManager;
        $this->state = $state;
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
            UpgradeIndexSettings::class,
            UpgradeAttributeEntitiesConfiguration::class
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

            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=REPLACE(value,"\"analyzer\"","\"an\"") WHERE `path` like "wyomind_elasticsearchcore/types/%/attributes";';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=REPLACE(value,"\"boost\"","\"bo\"") WHERE `path` like "wyomind_elasticsearchcore/types/%/attributes";';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=REPLACE(value,"\"fuzzy\"","\"fu\"") WHERE `path` like "wyomind_elasticsearchcore/types/%/attributes";';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=REPLACE(value,"\"prefix\"","\"pr\"") WHERE `path` like "wyomind_elasticsearchcore/types/%/attributes";';
            $requests[] = 'UPDATE ' . $coreConfigData . ' SET `value`=REPLACE(value,"\"suffix\"","\"su\"") WHERE `path` like "wyomind_elasticsearchcore/types/%/attributes";';

            // execute all update queries
            foreach ($requests as $request) {
                try {
                    $setup->getConnection()->query($request);
                } catch (\Exception $e) {
                }
            }

            $this->cacheManager->clean(['config']);
            $this->updateConfig();


            $this->moduleDataSetup->getConnection()->endSetup();
        }
    }

    /**
     * @throws InputException
     */
    public function updateConfig()
    {
        try {
            $this->state->setAreaCode('adminhtml');
            foreach ($this->storeManager->getStores() as $store) {
                $storeId = $store->getCode();
                $this->jsonConfigHelper->saveConfig($storeId);
            }
        } catch (\Exception $e) {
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
