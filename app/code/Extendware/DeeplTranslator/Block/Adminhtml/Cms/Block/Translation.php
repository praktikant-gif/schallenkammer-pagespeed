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
namespace Extendware\DeeplTranslator\Block\Adminhtml\Cms\Block;

use Extendware\DeeplTranslator\Helper\Data as translatorHelper;
use Magento\Backend\Block\Widget\Context;
use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Cms\Block\Adminhtml\Block\Edit\GenericButton;
use Magento\Framework\View\Element\UiComponent\Control\ButtonProviderInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\Component\Control\Container;

class Translation extends GenericButton implements ButtonProviderInterface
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
     * @param BlockRepositoryInterface $blockRepositoryInterface
     * @param StoreManagerInterface $storeManager
     * @param translatorHelper $translatorHelper
     */
    public function __construct(
        Context $context,
        BlockRepositoryInterface $blockRepositoryInterface,
        StoreManagerInterface $storeManager,
        translatorHelper $translatorHelper
    ) {
        $this->_storeManager = $storeManager;
        $this->_translatorHelper = $translatorHelper;
        parent::__construct($context, $blockRepositoryInterface);
    }

    /**
     * @return array
     */
    public function getButtonData()
    {
        $data = [];

        if ($this->getBlockId()) {
            $data = [
                'label' => __('Deepl Translate'),
                'class' => 'translate',
                'class_name' => Container::SPLIT_BUTTON,
                'options' => $this->getOptionsValues(),
            ];
        }

        return $data;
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
                'onclick' => sprintf("location.href = '%s';", $this->getUrl(
                    'extendware_deepltranslator/block/translation',
                    [
                        'block' => $this->getBlockId(),
                        'store' => $singleStore->getId(),
                    ]
                )),
            ];
        }

        return $options;
    }
}
