<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Block\Adminhtml\Catalog\Attribute;

use Extendware\DeeplTranslator\Helper\Data as translatorHelper;
use Magento\Backend\Block\Widget\Button\SplitButton;
use Magento\Backend\Block\Widget\Container;
use Magento\Backend\Block\Widget\Context;
use Magento\Framework\Registry;
use Magento\Store\Model\StoreManagerInterface;
use Extendware\DeeplTranslator\Helper\Data;

class Translation extends Container
{
    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;

    /**
     * @var Registry
     */
    protected $_coreRegistry;

    /**
     * @var Data
     */
    protected $helper;

    public function __construct(
        Context $context,
        Registry $coreRegistry,
        translatorHelper $translatorHelper,
        StoreManagerInterface $storeManager,
        Data $helper,
        array $data = []
    ) {
        $this->_storeManager = $storeManager;
        $this->_coreRegistry = $coreRegistry;
        $this->_translatorHelper = $translatorHelper;
        $this->helper = $helper;
        parent::__construct($context, $data);
    }

    protected function _prepareLayout()
    {
        $addButtonParams = [
            'id' => 'translate_attribute',
            'label' => __('DeepL Translate'),
            'class_name' => SplitButton::class,
            'class' => 'add',
            'button_class' => 'button',
            'options' => $this->_getStoreOptions(),
        ];
        $this->buttonList->add('add_new', $addButtonParams);

        return parent::_prepareLayout();
    }

    protected function _getStoreOptions()
    {
        $storeOptions = [];
        $attrId = $this->_coreRegistry->registry('entity_attribute')->getId();

        if ($attrId) {
            $stores = $this->_storeManager->getStores();
            $sourceStoreId = $this->helper->getGlobalConfigValue();

            // If no store is selected, set it to the ID assigned to auto detect
            if (!$sourceStoreId) {
                $sourceStoreId = 0;
            }

            foreach ($stores as $storeKey => $singleStore) {
                $storeOptions[$storeKey] = [
                    'label' => __($singleStore->getName() . ' - ' . $this->_translatorHelper->getLanguageByStoreId($singleStore)),
                    'onclick' => 'selectSourceStore(\'' . __(
                        'Please select source store.'
                    ) . '\', \'' . $this->getActionUrl($singleStore) . '\', \'' . $sourceStoreId . '\')',
                ];
            }
        }

        return $storeOptions;
    }

    public function getActionUrl($singleStore)
    {
        return $this->getUrl(
            'extendware_deepltranslator/attribute/translation',
            [
                        'attribute' => $this->_coreRegistry->registry('entity_attribute')->getId(),
                        'store' => $singleStore->getId(),
                    ]
        );
    }
}
