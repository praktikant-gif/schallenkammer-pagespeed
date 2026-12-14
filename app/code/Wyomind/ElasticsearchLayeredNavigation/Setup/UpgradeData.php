<?php
/**
 * Copyright © 2019 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */


namespace Wyomind\ElasticsearchLayeredNavigation\Setup;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Eav\Setup\EavSetupFactory;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\UpgradeDataInterface;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory;
use Wyomind\Framework\Helper\ModuleFactory;

/**
 * Class UpgradeData
 * @package Wyomind\ElasticsearchLayeredNavigation\Setup
 */
class UpgradeData implements UpgradeDataInterface
{

    /**
     * @var CollectionFactory
     */
    protected $storeCollectionFactory;
    /**
     * @var ModuleFactory
     */
    protected $frameworkFactory;
    /**
     * @var EavSetupFactory
     */
    protected $eavSetupFactory;
    /**
     * @var ModuleDataSetupInterface
     */
    protected $setupData;

    /**
     * UpgradeData constructor.
     * @param CollectionFactory $storeCollectionFactory
     * @param ModuleFactory $frameworkFactory
     * @param EavSetupFactory $eavSetupFactory
     * @param ModuleDataSetupInterface $setupData
     */
    public function __construct(
        CollectionFactory $storeCollectionFactory,
        ModuleFactory $frameworkFactory,
        EavSetupFactory $eavSetupFactory,
        ModuleDataSetupInterface $setupData
    ) {
    
        $this->storeCollectionFactory = $storeCollectionFactory;
        $this->frameworkFactory = $frameworkFactory;
        $this->eavSetupFactory = $eavSetupFactory;
        $this->setupData = $setupData;
    }

    /**
     * @param ModuleDataSetupInterface $setup
     * @param ModuleContextInterface $context
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Zend_Validate_Exception
     */
    public function upgrade(
        ModuleDataSetupInterface $setup,
        ModuleContextInterface $context
    ) {
    

        if (version_compare($context->getVersion(), '2.3.0') < 0) {
            $setup->startSetup();

            $zones = ["left", "top", "right"];
            $pages = ["search", "category"];

            $stores = $this->storeCollectionFactory->create();

            $storesIds = [0];

            foreach ($stores as $store) {
                $storesIds[] = $store->getStoreId();
            }

            $config = $this->frameworkFactory->create();

            foreach ($storesIds as $storeId) {
                foreach ($zones as $zone) {
                    foreach ($pages as $page) {
                        $layers = $config->getStoreConfig("wyomind_elasticsearchlayerednavigation/settings/display/" . $page . "/layer/" . $zone . "/attributes", $storeId);

                        if (strlen($layers) > 1 && (substr($layers, 0, 1) == "{" || substr($layers, 0, 1) == "[")) {
                            $methodEncode = "json_encode";
                            $methodDecode = "json_decode";
                            $layers = $methodDecode($layers, true);
                        } elseif (strlen($layers) > 1) {
                            $methodEncode = "serialize";
                            $methodDecode = "unserialize";
                            $layers = $methodDecode($layers);
                        } else {
                            continue;
                        }
                        foreach ($layers as $id => $layer) {
                            if (!isset($layers[$id]['show_more_less'])) {
                                $layers[$id]['show_more_less'] = 0;
                            }
                            if (!isset($layers[$id]['show_more_less_nb_values'])) {
                                $layers[$id]['show_more_less_nb_values'] = 5;
                            }
                            if (!isset($layers[$id]['show_layer_filter'])) {
                                $layers[$id]['show_layer_filter'] = 0;
                            }
                        }
                        $layers = $methodEncode($layers) . "\n";
                        $config->setStoreConfig("wyomind_elasticsearchlayerednavigation/settings/display/" . $page . "/layer/" . $zone . "/attributes", $layers, $storeId);
                    }
                }
            }

            $setup->endSetup();
        }

        if (version_compare($context->getVersion(), '3.0.0') < 0) {
            $setup->startSetup();

            $zones = ["left", "top", "right", "mobile"];
            $pages = ["search", "category"];

            $stores = $this->storeCollectionFactory->create();

            $storesIds = [0];

            foreach ($stores as $store) {
                $storesIds[] = $store->getStoreId();
            }

            $config = $this->frameworkFactory->create();

            foreach ($storesIds as $storeId) {
                foreach ($zones as $zone) {
                    foreach ($pages as $page) {
                        $layers = $config->getStoreConfig("wyomind_elasticsearchlayerednavigation/settings/display/" . $page . "/layer/" . $zone . "/attributes", $storeId);

                        if (strlen($layers) > 1 && (substr($layers, 0, 1) == "{" || substr($layers, 0, 1) == "[")) {
                            $methodEncode = "json_encode";
                            $methodDecode = "json_decode";
                            $layers = $methodDecode($layers, true);
                        } elseif (strlen($layers) > 1) {
                            $methodEncode = "serialize";
                            $methodDecode = "unserialize";
                            $layers = $methodDecode($layers);
                        } else {
                            continue;
                        }
                        foreach ($layers as $id => $layer) {
                            if (!isset($layers[$id]['closed'])) {
                                $layers[$id]['closed'] = 0;
                            }
                            if (!isset($layers[$id]['generate_url'])) {
                                $layers[$id]['generate_url'] = 1;
                            }
                            if (!isset($layers[$id]['no_follow'])) {
                                $layers[$id]['no_follow'] = 0;
                            }
                        }
                        $layers = $methodEncode($layers) . "\n";
                        $config->setStoreConfig("wyomind_elasticsearchlayerednavigation/settings/display/" . $page . "/layer/" . $zone . "/attributes", $layers, $storeId);
                    }
                }
            }

            $setup->endSetup();
        }

        if (version_compare($context->getVersion(), '5.0.0') < 0) {
            $setup->startSetup();

            /** @var \Magento\Eav\Setup\EavSetup $eavSetup */
            $eavSetup = $this->eavSetupFactory->create(['setup' => $this->setupData]);

            $types = ['top', 'left', 'right', 'mobile'];

            foreach ($types as $type) {
                $eavSetup->addAttribute(
                    Category::ENTITY,
                    $type . '_layer_use_store_config',
                    [
                        'group' => 'General Information',
                        'label' => ucfirst($type) . ' layer attributes - use config',
                        'type' => 'int',
                        'input' => 'text',
                        'default' => 1,
                        'note' => '',
                        'frontend' => '',
                        'source' => '',
                        'global' => Attribute::SCOPE_GLOBAL,
                        'visible' => false,
                        'required' => false,
                        'user_defined' => false,
                        'visible_on_front' => false,
                        'unique' => false
                    ]
                );

                $eavSetup->addAttribute(
                    Category::ENTITY,
                    $type . '_layer_enable',
                    [
                        'group' => 'General Information',
                        'label' => ucfirst($type) . ' layer attributes - enable',
                        'type' => 'int',
                        'input' => 'text',
                        'default' => 1,
                        'note' => '',
                        'frontend' => '',
                        'source' => '',
                        'global' => Attribute::SCOPE_GLOBAL,
                        'visible' => false,
                        'required' => false,
                        'user_defined' => false,
                        'visible_on_front' => false,
                        'unique' => false
                    ]
                );

                $eavSetup->addAttribute(
                    Category::ENTITY,
                    $type . '_layer',
                    [
                        'group' => 'General Information',
                        'label' => ucfirst($type) . ' layer attributes',
                        'type' => 'text',
                        'input' => 'text',
                        'default' => '',
                        'note' => '',
                        'backend' => '',
                        'frontend' => '',
                        'source' => '',
                        'global' => Attribute::SCOPE_GLOBAL,
                        'visible' => false,
                        'required' => false,
                        'user_defined' => false,
                        'visible_on_front' => false,
                        'unique' => false
                    ]
                );
            }

            $setup->endSetup();
        }

    }
}
