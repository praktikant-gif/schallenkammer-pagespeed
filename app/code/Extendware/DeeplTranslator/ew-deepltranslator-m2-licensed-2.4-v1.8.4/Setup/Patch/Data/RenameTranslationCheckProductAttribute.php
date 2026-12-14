<?php
namespace Extendware\DeeplTranslator\Setup\Patch\Data;

use Magento\Catalog\Model\Product;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;
use Magento\Framework\App\ProductMetadataInterface;

class RenameTranslationCheckProductAttribute implements DataPatchInterface, PatchRevertableInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * @var EavSetupFactory
     */
    private $eavSetupFactory;
    /**
     * @var ProductMetadataInterface
     */
    private $productMetadata;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param EavSetupFactory $eavSetupFactory
     * @param ProductMetadataInterface $productMetadata
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        EavSetupFactory $eavSetupFactory,
        ProductMetadataInterface $productMetadata
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->eavSetupFactory = $eavSetupFactory;
        $this->productMetadata = $productMetadata;
    }

    /**
     * {@inheritdoc}
     */
    public function apply()
    {
        $currentVersion = $this->productMetadata->getVersion();

        // Check if the current version is within the allowed range
        if (version_compare($currentVersion, '1.5.3', '>=')) {
            $this->moduleDataSetup->getConnection()->startSetup();
            /** @var EavSetup $eavSetup */
            $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);

            // Get the attribute ID by code
            $attributeId = $eavSetup->getAttributeId(
                Product::ENTITY,
                'translation_check'
            );

            // Modify the attribute label
            if ($attributeId) {
                $eavSetup->updateAttribute(
                    Product::ENTITY,
                    $attributeId,
                    'frontend_label',
                    'Ignore Translation'
                );
            }

            $this->moduleDataSetup->getConnection()->endSetup();
        }
    }

    /**
     * @return void
     */
    public function revert()
    {
        $this->moduleDataSetup->getConnection()->startSetup();
        /** @var EavSetup $eavSetup */
        $eavSetup = $this->eavSetupFactory->create(['setup' => $this->moduleDataSetup]);
        $eavSetup->removeAttribute(Product::ENTITY, 'translation_check');
        $this->moduleDataSetup->getConnection()->endSetup();
    }

    /**
     * {@inheritdoc}
     */
    public function getAliases()
    {
        return [];
    }

    /**
     * {@inheritdoc}
     */
    public static function getDependencies()
    {
        return [
            AddTranslationCheckProductAttribute::class, // The previous patch class
        ];
    }
}
