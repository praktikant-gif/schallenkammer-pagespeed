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
namespace Extendware\DeeplTranslator\Model\Translator;

use Extendware\DeeplTranslator\Api\TranslatorInterface;
use Extendware\DeeplTranslator\Helper\Data as translatorHelper;
use Magento\Catalog\Model\ResourceModel\Attribute as attributeResource;
use Magento\Eav\Api\AttributeRepositoryInterface;
use Magento\Framework\Exception\InputException;

class Attribute
{
    /**
     * @var AttributeRepositoryInterface
     */
    protected $_attributeRepository;

    /**
     * @var attributeResource
     */
    protected $_attributeResource;

    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @var TranslatorInterface
     */
    protected $_translateApi;

    /**
     * @param AttributeRepositoryInterface $attributeRepository
     * @param attributeResource $attributeResource
     * @param translatorHelper $translatorHelper
     * @param TranslatorInterface $translateApi
     */
    public function __construct(
        AttributeRepositoryInterface $attributeRepository,
        attributeResource $attributeResource,
        translatorHelper $translatorHelper,
        TranslatorInterface $translateApi
    ) {
        $this->_attributeRepository = $attributeRepository;
        $this->_attributeResource = $attributeResource;
        $this->_translatorHelper = $translatorHelper;
        $this->_translateApi = $translateApi;
    }

    /**
     * @param $AttributeId
     * @param $storeId
     * @param mixed $AttributeId
     * @param mixed $attributeId
     * @param mixed $source
     *
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     *
     * @return void
     */
    public function translateAttribute($attributeId, $storeId, $source = false)
    {
        $sourceLanguage = null;
        if (!is_numeric($storeId)) {
            throw new InputException(__('Please provide store ID in numeric value'));
        }

        $attributeModel = $this->_attributeRepository->get('catalog_product', $attributeId);
        $destinationLanguage = $this->_translatorHelper->getLanguageByStoreId($storeId);

        //translation for attribute labels start
        $label = $attributeModel->getStoreLabels();
        $defaultLabel = $attributeModel->getFrontendLabel();
        $sourceStoreId = $this->_translatorHelper->getGlobalConfigValue();
        $sourceLanguage = $this->_translatorHelper->getSourceLanguage($sourceStoreId);

        if ($destinationLanguage == $sourceLanguage) {
            throw new InputException(__('Source language and the target language must be different.'));
        }

        if ($sourceStoreId && isset($label[$sourceStoreId]) && $label[$sourceStoreId]) {
            $label[$storeId] = $this->_translateApi->translate($label[$sourceStoreId], $destinationLanguage, $sourceLanguage);
        } else {
            $label[$storeId] = $this->_translateApi->translate($defaultLabel, $destinationLanguage, $sourceLanguage);
        }

        $attributeModel->setStoreLabels($label);
        $attributeModel->setFrontendLabels($label);
        //translation for attribute labels end

        //translation for attribute options start
        if (in_array($attributeModel->getFrontendInput(), ['select', 'multiselect'])) {
            $attOptions = $attributeModel->getOptions();

            if (!empty($attOptions)) {
                foreach ($attOptions as $attOption) {
                    if ($attOption->getValue()) {
                        $defaultOptionLabel = $attOption->getLabel();

                        if (trim($defaultOptionLabel)) {
                            $translatedOptionLabel = $this->_translateApi->translate($defaultOptionLabel, $destinationLanguage, $sourceLanguage);

                            if ($defaultOptionLabel == $translatedOptionLabel) {
                                continue;
                            }
                            $connection = $this->_attributeResource->getConnection();
                            $table = $this->_attributeResource->getTable('eav_attribute_option_value');
                            $connection->delete($table, ['option_id = ?' => $attOption->getValue(), 'store_id = ?' => $storeId]);
                            $optionValue = [
                                'option_id' => $attOption->getValue(),
                                'store_id' => $storeId,
                                'value' => $translatedOptionLabel,
                            ];
                            $connection->insert($table, $optionValue);
                        }
                    }
                }
            }
        }
        //translation for attribute options end

        $this->_attributeRepository->save($attributeModel);
    }
}
