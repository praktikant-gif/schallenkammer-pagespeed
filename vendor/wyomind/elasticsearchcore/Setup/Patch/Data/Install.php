<?php

namespace Wyomind\ElasticsearchCore\Setup\Patch\Data;

use Magento\Framework\Module\ModuleResource;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;

use Wyomind\ElasticsearchCore\Setup\ProductSetupFactory;

class Install implements DataPatchInterface, PatchRevertableInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    protected $moduleDataSetup;
    protected $productSetupFactory;

    const version = '1.0.0';
    protected $dataVersion = 0;

    /**
     * InstallData constructor.
     * @param ModuleDataSetupInterface $moduleDataSetup
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        ProductSetupFactory      $productSetupFactory,
        ModuleResource           $moduleResource
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->productSetupFactory = $productSetupFactory;
        $this->dataVersion = $moduleResource->getDataVersion("Wyomind_ElasticsearchCore");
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

    public function apply()
    {

        if (version_compare($this->dataVersion, self::version) >= 0) {
            $this->moduleDataSetup->getConnection()->startSetup();
            $productSetup = $this->productSetupFactory->create(['setup' => $this->moduleDataSetup]);
            $productSetup->installEntities();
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
