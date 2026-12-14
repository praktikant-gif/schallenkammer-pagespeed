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
namespace Extendware\DeeplTranslator\Model\Config\Source;
use Magento\Framework\Option\ArrayInterface;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Eav\Model\Entity\Attribute\Source\AbstractSource;
use Extendware\DeeplTranslator\Helper\Data as translatorHelper;

class TranslateSourceStores extends AbstractSource implements ArrayInterface
{
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;
    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @param StoreManagerInterface $storeManager
     * @param translatorHelper $translatorHelper
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        translatorHelper $translatorHelper
    )
    {
        $this->storeManager = $storeManager;
        $this->_translatorHelper = $translatorHelper;
    }

    /**
     * @return array|array[]
     */
    public function getAllOptions()
    {
        $options = [
            [
                'value' => 'default',
                'label' => __('Use Config'),
            ],
            [
                'value' => '0',
                'label' => __('Auto Detect'),
            ]
        ];

        $stores = $this->storeManager->getStores();
        foreach ($stores as $singleStore) {
            $options[] = [
                'value' => $singleStore->getId(),
                'label' => $singleStore->getName() . ' - ' . $this->_translatorHelper->getLanguageByStoreId($singleStore),
            ];
        }

        return $options;
    }

    /**
     * @return array|array[]
     */
    public function toOptionArray()
    {
        return $this->getAllOptions();
    }

    // This method is needed by AbstractSource but you can leave it empty if not used
    public function getOptionText($value)
    {
        return null;
    }
}
