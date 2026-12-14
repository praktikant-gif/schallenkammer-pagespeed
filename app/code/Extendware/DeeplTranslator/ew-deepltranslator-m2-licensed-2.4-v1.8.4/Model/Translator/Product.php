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
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\ResourceModel\Product as productResource;
use Magento\Framework\Exception\InputException;
use Magento\Catalog\Api\Data\ProductCustomOptionInterface;
use Psr\Log\LoggerInterface;
use Magento\Catalog\Api\Data\ProductInterface;

class Product
{
    const ENABLE_CUSTOM_OPTION = "ext_custom_option";
    /**
     * @var ProductRepositoryInterface
     */
    protected $_productRepository;

    /**
     * @var productResource
     */
    protected $_productResource;

    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @var TranslatorInterface
     */
    protected $_translateApi;

    /**
     * @var ProductCustomOptionInterface
     */
    protected $_option;

    /**
     * @var LoggerInterface
     */
    protected $_logger;

    /**
     * @param ProductRepositoryInterface $productRepository
     * @param productResource $productResource
     * @param translatorHelper $translatorHelper
     * @param TranslatorInterface $translateApi
     * @param ProductCustomOptionInterface $option
     * @param LoggerInterface $logger
     */
    public function __construct(
        ProductRepositoryInterface   $productRepository,
        productResource              $productResource,
        translatorHelper             $translatorHelper,
        TranslatorInterface          $translateApi,
        ProductCustomOptionInterface $option,
        LoggerInterface              $logger
    )
    {
        $this->_productRepository = $productRepository;
        $this->_productResource = $productResource;
        $this->_translatorHelper = $translatorHelper;
        $this->_translateApi = $translateApi;
        $this->_option = $option;
        $this->_logger = $logger;
    }

    /**
     * @param $productId
     * @param $storeId
     * @param $source
     *
     * @return void
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     *
     */
    public function translateProduct($productId, $storeId, $source = false)
    {
        if (!is_numeric($storeId)) {
            throw new InputException(__('Please provide store ID in numeric value'));
        }

        $destinationLanguage = $this->_translatorHelper->getLanguageByStoreId($storeId);
        $productAttributes = $this->_translatorHelper->getTranslatableProductAttributes();
        $destinationProduct = $this->_productRepository->getById($productId, true, $storeId);

        //soruce selection start
        $sourceLanguage = null;
        $selectedStoreDetails = $this->_translatorHelper->getSourceSelection($source, $destinationProduct);
        $sourceProduct = $this->_productRepository->getById($productId, true, $selectedStoreDetails['source']);
        $sourceLanguage = $selectedStoreDetails['source_lang'];
        if ($destinationLanguage == $sourceLanguage) {
            throw new InputException(__('The source language and the target language must be different.'));
        }
        //soruce selection end

        $translationCheck = $destinationProduct->getData('translation_check');

        if ($sourceProduct && ($translationCheck == 0)) {
            foreach ($productAttributes as $productAttribute) {
                $productAttributeValue = $sourceProduct->getData($productAttribute);

                if ($productAttributeValue) {
                    $productAttributeValueTranslated = $this->_translateApi->translate($productAttributeValue, $destinationLanguage, $sourceLanguage);

                    if ($productAttributeValue == $productAttributeValueTranslated) {
                        continue;
                    }
                    $destinationProduct->setData($productAttribute, $productAttributeValueTranslated);
                    $this->_productResource->saveAttribute($destinationProduct, $productAttribute);
                }

                // Translates the option title of a configurable item.
                if ($sourceProduct->getTypeId() ==\Magento\Catalog\Model\Product\Type::TYPE_BUNDLE ) {
                    $optionsCollection = $sourceProduct->getTypeInstance(true)->getOptionsCollection($sourceProduct);
                    foreach ($optionsCollection as $options) {
                        $this->translateBundleItemTitle($options, $destinationLanguage, $sourceLanguage, $destinationProduct);
                    }
                }

                //Translate: "If the custom option is selected from the configuration."
                if ($productAttribute === self::ENABLE_CUSTOM_OPTION) {
                    // Get existing custom options for the destination product
                    $existingOptions = $sourceProduct->getOptions();
                    $this->translateCustomOptions($existingOptions, $destinationLanguage, $sourceLanguage, $destinationProduct);
                }
            }

            //Set translation date
            if(!$this->_translatorHelper->getDeeplDryMode()) {
                $destinationProduct->setData('translation_date', date('Y-m-d'));
                $this->_productResource->saveAttribute($destinationProduct, 'translation_date');
            }
            //Set translation date end

            //set translation source
            $translatorHelperClass = $this->_translatorHelper;
            if ($source != $translatorHelperClass::DEEPL_USE_ATTRIBUTE_VALUE) {
                $destinationProduct->setData('translate_source', $source);
                $this->_productResource->saveAttribute($destinationProduct, 'translate_source');
            }
            //set translation source
        }
    }

    /**
     * Translate custom options of a product to the destination language.
     *
     * @param array|null $existingOptions
     * @param string $destinationLanguage
     * @param string $sourceLanguage
     * @param \Magento\Catalog\Api\Data\ProductInterface $destinationProduct
     * @return void
     */
    public function translateCustomOptions($existingOptions, $destinationLanguage, $sourceLanguage, $destinationProduct)
    {
        foreach ($existingOptions as $existingOption) {
            $this->translateOptionTitle($existingOption, $destinationLanguage, $sourceLanguage, $destinationProduct);
            $this->translateOptionValues($existingOption, $destinationLanguage, $sourceLanguage, $destinationProduct);
        }
    }

    /**
     * Translate option values to the specified destination language.
     *
     * @param mixed $existingOption
     * @param string $destinationLanguage
     * @param string $sourceLanguage
     * @param ProductInterface $destinationProduct
     *
     * @return void
     */
    public function translateOptionValues($existingOption, $destinationLanguage, $sourceLanguage, $destinationProduct)
    {
        $optionValues = $existingOption->getValues();
        if ($optionValues !== null) {
            // Process each option value
            foreach ($optionValues as $value) {
                // Get the title of the checkbox option value
                $checkboxTitle = $value->getTitle();
                // Translate the title
                $translatedCheckboxTitle = $this->_translateApi->translate($checkboxTitle, $destinationLanguage, $sourceLanguage);
                // Check if the translated title differs from the original
                if ($translatedCheckboxTitle != $checkboxTitle) {
                    $value->setStoreId($destinationProduct->getStoreId())->setTitle($translatedCheckboxTitle);
                    try {
                        // Save the updated option value
                        $value->save();
                    } catch (\Exception $exception) {
                        $this->_logger->error('Error translating custom option value: ' . $exception->getMessage());
                    }
                }
            }
        }
    }

    /**
     * Translate option title to the specified destination language.
     *
     * @param mixed $existingOption
     * @param string $destinationLanguage
     * @param string $sourceLanguage
     * @param ProductInterface $destinationProduct
     *
     * @return void
     */
    public function translateOptionTitle($existingOption, $destinationLanguage, $sourceLanguage, $destinationProduct)
    {
        $translatedOptionTitle = $this->_translateApi->translate($existingOption->getTitle(), $destinationLanguage, $sourceLanguage);
        // Check if the translated title differs from the original
        if ($translatedOptionTitle != $existingOption->getTitle()) {

            // Update the title of the existing option
            $existingOption->setStoreId($destinationProduct->getStoreId())->setTitle($translatedOptionTitle);
            try {
                // Save the updated option
                $existingOption->save();
            } catch (\Exception $exception) {
                $this->_logger->error('Error translating custom options: ' . $exception->getMessage());
            }
        }
    }

    /**
     * Translates the title of a bundle item option to the destination language.
     *
     * @param mixed $existingOption
     * @param string $destinationLanguage
     * @param string $sourceLanguage
     * @param ProductInterface $destinationProduct
     * @return void
     */
    public function translateBundleItemTitle($existingOption, $destinationLanguage, $sourceLanguage, $destinationProduct)
    {
        $translatedOptionTitle = $this->_translateApi->translate($existingOption->getTitle(), $destinationLanguage, $sourceLanguage);
        // Check if the translated title differs from the original
        if ($translatedOptionTitle != $existingOption->getTitle()) {

            // Update the title of the existing option
            $existingOption->setStoreId($destinationProduct->getStoreId())->setTitle($translatedOptionTitle);
            try {
                // Save the updated option
                $existingOption->save();
            } catch (\Exception $exception) {
                $this->_logger->error('Error translating bundle options title: ' . $exception->getMessage());
            }
        }
    }
}
