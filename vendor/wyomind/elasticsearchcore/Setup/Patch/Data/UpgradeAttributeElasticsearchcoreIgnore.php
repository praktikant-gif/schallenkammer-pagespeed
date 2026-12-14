<?php

namespace Wyomind\ElasticsearchCore\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Eav\Model\Entity\Attribute\ScopedAttributeInterface;
use Magento\Framework\Module\ModuleResource;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Magento\Eav\Setup\EavSetupFactory;

class UpgradeAttributeElasticsearchcoreIgnore implements DataPatchInterface, PatchRevertableInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    protected $moduleDataSetup;
    protected $eavSetupFactory;

    const version = '3.2.1';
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
            Install::class
        ];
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

            $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
            $eavSetup->addAttribute(
                Product::ENTITY,
                'elasticsearchcore_ignore',
                [
                    'group' => "Wyomind Elasticsearch Core",
                    'type' => 'int',
                    'backend' => '',
                    'frontend' => '',
                    'label' => 'Ignore the product for indexation',
                    'input' => 'boolean',
                    'class' => '',
                    'source' => 'Magento\Eav\Model\Entity\Attribute\Source\Boolean',
                    'global' => ScopedAttributeInterface::SCOPE_STORE,
                    'visible' => true,
                    'required' => true,
                    'user_defined' => false,
                    'default' => '0',
                    'searchable' => false,
                    'filterable' => false,
                    'comparable' => false,
                    'visible_on_front' => false,
                    'used_in_product_listing' => false,
                    'unique' => false,
                    'apply_to' => ''
                ]
            );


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
