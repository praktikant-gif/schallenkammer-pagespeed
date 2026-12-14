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
namespace Extendware\DeeplTranslator\Ui\Component\MassAction\General\Translation;

use Extendware\DeeplTranslator\Helper\Data as translatorHelper;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use JsonSerializable;

class Selection implements JsonSerializable
{
    /**
     * @var StoreManagerInterface
     */
    protected $_storeManagement;

    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @var UrlInterface
     */
    protected $_urlBuilder;

    /**
     * @var array
     */
    protected $_data;

    /**
     * @var string
     */
    protected $_key;

    /**
     * @param StoreManagerInterface $storeManagement
     * @param translatorHelper $translatorHelper
     * @param UrlInterface $urlBuilder
     * @param array $data
     */
    public function __construct(
        StoreManagerInterface $storeManagement,
        translatorHelper $translatorHelper,
        UrlInterface $urlBuilder,
        string $key = '',
        array $data = []
    ) {
        $this->_storeManagement = $storeManagement;
        $this->_translatorHelper = $translatorHelper;
        $this->_data = $data;
        $this->_urlBuilder = $urlBuilder;
        $this->_key = $key;
    }

    /**
     * @return array
     */
    #[\ReturnTypeWillChange]
    public function jsonSerialize() {
        $selections = [];
        $stores = $this->_storeManagement->getStores();
        if ($this->_key) {
            foreach ($stores as $singleStore) {
                $singleLanguage = $singleStore->getName() . ' - ' . $this->_translatorHelper->getLanguageByStoreId($singleStore);
                $selections['translate_store_' . $singleStore->getId()] = [
                    'type' => 'translate_store_' . $singleStore->getId(),
                    'label' => $singleLanguage,
                    'html' => $this->getSourceHtml($stores),
                    'url' => $this->_urlBuilder->getUrl(
                        $this->_key,
                        ['store' => $singleStore->getId()]
                    ),
                ];
            }
            $selections = array_values($selections);
        }

        return $selections;
    }

    /**
     * Retrieve the secret key.
     *
     * @return string
     */
    public function getSecretKey() {
        return $this->_key;
    }

    /**
     * Retrieve the secret key.
     *
     * @return string
     */
    public function getSourcePopupStatus() {
        if($this->_data['showSourcePopup']){
            return true;
        }

        return false;
    }

    /**
     * Retrieve the Source stores language.
     *
     * @param $stores
     *
     * @return string
     */
    public function getSourceHtml($stores) {
        if(!$this->getSourcePopupStatus()){
            return false;
        }
        $html = 'Please select source store.<br><br>';
        $html = '<select class="admin__control-select translation-source" name="source">';

        // Add "attribute_value" option
        $html .= '<option value="'.translatorHelper::DEEPL_USE_ATTRIBUTE_VALUE.'">Use Attribute value</option>';
        // Add the "Use Config" option
        $html .= '<option value="'.translatorHelper::DEEPL_USE_CONFIG.'">Use Config</option>';

        // Add the "Auto Detect" option
        $html .= '<option value="'.translatorHelper::DEEPL_AUTO_DETECT.'">Auto Detect</option>';
        foreach ($stores as $singleStore) {
            $name = $singleStore->getName();
            $lan = $this->_translatorHelper->getLanguageByStoreId($singleStore);
            $singleLanguage = $name . ' - ' . $lan;
            $html .= '<option value="' . $singleStore->getId() . '">' . $singleLanguage . '</option>';
        }
        $html .= '</select>';

        return $html;
    }
}
