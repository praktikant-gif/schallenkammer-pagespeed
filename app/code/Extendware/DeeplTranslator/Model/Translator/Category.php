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
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\ResourceModel\Category as categoryResource;
use Magento\Framework\Exception\InputException;

class Category
{
    /**
     * @var CategoryRepositoryInterface
     */
    protected $_categoryRepository;

    /**
     * @var categoryResource
     */
    protected $_categoryResource;

    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @var TranslatorInterface
     */
    protected $_translateApi;

    /**
     * @param CategoryRepositoryInterface $categoryRepository
     * @param categoryResource $categoryResource
     * @param translatorHelper $translatorHelper
     * @param TranslatorInterface $translateApi
     */
    public function __construct(
        CategoryRepositoryInterface $categoryRepository,
        categoryResource $categoryResource,
        translatorHelper $translatorHelper,
        TranslatorInterface $translateApi
    ) {
        $this->_categoryRepository = $categoryRepository;
        $this->_categoryResource = $categoryResource;
        $this->_translatorHelper = $translatorHelper;
        $this->_translateApi = $translateApi;
    }

    /**
     * @param $CategoryId
     * @param $storeId
     * @param mixed $categoryId
     * @param mixed $source
     *
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     *
     * @return void
     */
    public function translateCategory($categoryId, $storeId, $source = false)
    {
        if (!is_numeric($storeId)) {
            throw new InputException(__('Please provide store ID in numeric value'));
        }

        $destinationLanguage = $this->_translatorHelper->getLanguageByStoreId($storeId);
        $categoryAttributes = $this->_translatorHelper->getTranslatableCategoryAttributes();
        $destinationCategory = $this->_categoryRepository->get($categoryId, $storeId);

        //soruce selection start
        $sourceLanguage = null;
        $selectedStoreDetails = $this->_translatorHelper->getSourceSelection($source, $destinationCategory, 'category_translate_source');
        $sourceCategory = $this->_categoryRepository->get($categoryId,$selectedStoreDetails['source']);
        $sourceLanguage = $selectedStoreDetails['source_lang'];
        //soruce selection end

        if ($sourceCategory) {
            foreach ($categoryAttributes as $categoryAttribute) {
                $categoryAttributeValue = $sourceCategory->getData($categoryAttribute);

                if ($categoryAttributeValue) {
                    $categoryAttributeValueTranslated = $this->_translateApi->translate($categoryAttributeValue, $destinationLanguage, $sourceLanguage);

                    if ($categoryAttributeValue == $categoryAttributeValueTranslated) {
                        continue;
                    }
                    $destinationCategory->setData($categoryAttribute, $categoryAttributeValueTranslated);
                    $this->_categoryResource->saveAttribute($destinationCategory, $categoryAttribute);
                }
            }
            $translatorHelperClass = $this->_translatorHelper;

            if($source != $translatorHelperClass::DEEPL_USE_ATTRIBUTE_VALUE){
                $destinationCategory->setData("category_translate_source", $source);
                $this->_categoryResource->saveAttribute($destinationCategory, 'category_translate_source');
            }
        }
    }
}
