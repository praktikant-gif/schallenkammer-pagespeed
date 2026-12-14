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
namespace Extendware\DeeplTranslator\Block\Adminhtml\Catalog\Category;

use Extendware\DeeplTranslator\Helper\Data as translatorHelper;
use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Block\Adminhtml\Category\AbstractCategory;
use Magento\Catalog\Model\CategoryFactory;
use Magento\Catalog\Model\ResourceModel\Category\Tree as catTree;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\Component\Control\Container;

class Translation extends AbstractCategory implements ButtonProviderInterface
{
    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;
    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param StoreManagerInterface $storeManager
     * @param translatorHelper $translatorHelper
     * @param catTree $catTree
     * @param CategoryFactory $categoryFactory
     */
    public function __construct(
        Context $context,
        Registry $registry,
        StoreManagerInterface $storeManager,
        translatorHelper $translatorHelper,
        catTree $catTree,
        CategoryFactory $categoryFactory,
        array $data = []
    ) {
        $this->_storeManager = $storeManager;
        $this->_translatorHelper = $translatorHelper;
        parent::__construct(
            $context,
            $catTree,
            $registry,
            $categoryFactory,
            $data
        );
    }

    /**
     * @return array
     */
    public function getButtonData()
    {
        if ($this->getCategory()->isReadonly()) {
            return [];
        }

        return [
            'label' => __('Deepl Translate'),
            'class' => 'save',
            'class_name' => Container::SPLIT_BUTTON,
            'options' => $this->getOptionsValues(),
        ];
    }

    /**
     * @return array
     */
    protected function getOptionsValues()
    {
        $stores = $this->_storeManager->getStores();

        foreach ($stores as $singleStore) {
            $singleLanguage = $singleStore->getName() . ' - ' . $this->_translatorHelper->getLanguageByStoreId($singleStore);
            $options[] = [
                'label' => $singleLanguage,
                'onclick' => 'selectSourceStore(\'' . __(
                        'Please select source store.'
                    ) . '\', \'' . $this->getActionUrl($singleStore) . '\', \'' . null . '\')', // Pass the store ID as the source
            ];
        }

        return $options;
    }

    public function getActionUrl($singleStore)
    {
        return $this->getUrl(
            'extendware_deepltranslator/category/translation',
            [
                        'category' => $this->getCategory()->getId(),
                        'store' => $singleStore->getId(),
                    ]
        );
    }
}
