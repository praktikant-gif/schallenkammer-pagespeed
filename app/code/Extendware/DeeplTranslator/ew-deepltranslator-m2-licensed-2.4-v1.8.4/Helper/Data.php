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
namespace Extendware\DeeplTranslator\Helper;

use Extendware\Core\Model\ExtendwareModule;
use Extendware\DeeplTranslator\Model\Config\Source\ProductAttributes;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\User\Model\ResourceModel\User\CollectionFactory as UserCollectionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Psr\Log\LoggerInterface;

class Data extends AbstractHelper
{
    const DEEPL_AUTO_DETECT = '0';
    const DEEPL_USE_CONFIG = 'default';
    const DEEPL_USE_ATTRIBUTE_VALUE = 'attribute_value';
    public const DEEPL_SOURCE_STORE_LOCALE = 'deepltranslator/general/source_store_locale';
    public const DEFAULT_LOCALE = 'general/locale/code';
    public const DEEPL_API_SUBSCRIPTION = 'deepltranslator/general/api';
    public const DEEPL_API_KEY = 'deepltranslator/general/key';
    public const DEEPL_API_IGNORETAGS = 'deepltranslator/general/ignoretags';
    const DEEPL_API_HANDLE_BACKTICKS = 'deepltranslator/general/handle_backticks';
    public const DEEPL_PRODUCT_ATTRIBUTES = 'deepltranslator/general/product_attributes';
    public const DEEPL_CATEGORY_ATTRIBUTES = 'deepltranslator/general/category_attributes';
    public const DEEPL_PAGE_ATTRIBUTES = 'deepltranslator/general/page_attributes';
    public const DEEPL_API_URL_FREE = 'https://api-free.deepl.com/v2/';
    public const DEEPL_API_URL = 'https://api.deepl.com/v2/';
    public const MODULE_NAME = 'Extendware_DeeplTranslator';
    const DEEPL_ALLOWED_LANG_PATH = 'deepltranslator/general/allowed_languages';
    const HTML_CUSTOM_ENCODE = 'encode';
    const DEEPL_TAG_HANDLING = 'deepltranslator/general/tag_handling';
    const DEEPL_FORMALITY = 'deepltranslator/general/formality';
    const DEEPL_DRY = 'deepltranslator/developer/dry';
    const DEEPL_LOGS = 'deepltranslator/developer/logs';
    public const DEEPL_LANGUAGES = [
        'BG',
        'CS',
        'DA',
        'DE',
        'EL',
        'EN',
        'ES',
        'ET',
        'FI',
        'FR',
        'HU',
        'ID',
        'IT',
        'JA',
        'LT',
        'LV',
        'NL',
        'NB',
        'PT',
        'RO',
        'RU',
        'UK',
        'PL',
        'SK',
        'SL',
        'SV',
        'TR',
        'ZH',
        'EN-GB',
        'EN-US',
        'PT-BR',
        'PT-PT',
    ];

    public const DEEPL_MULTI_COUNTRY_LANGUAGES = [
        'EN_GB',
        'EN_US',
        'PT_BR',
        'PT_PT',
    ];

    private $specialCharacterReplacements = [
        'chr(96)' => "`",
        '&#124;' => "|"
    ];

    /**
     * @var ProductAttributes
     */
    protected $_productAttributes;

    /**
     * @var WriterInterface
     */
    protected $_configWriter;

    /**
     * @var UserCollectionFactory
     */
    protected $_userCollectionFactory;

    /**
     * @var ExtendwareModule
     */
    protected $_extendwareModule;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var LoggerInterface
     */
    protected $logger;

    /**
     * @param Context $context
     * @param UserCollectionFactory $userCollectionFactory
     * @param ProductAttributes $productAttributes
     * @param WriterInterface $configWriter
     * @param ExtendwareModule $extendwareModule
     * @param ScopeConfigInterface $scopeConfig
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        UserCollectionFactory $userCollectionFactory,
        ProductAttributes $productAttributes,
        WriterInterface $configWriter,
        ExtendwareModule $extendwareModule,
        ScopeConfigInterface $scopeConfig,
        LoggerInterface $logger
    ) {
        $this->_productAttributes = $productAttributes;
        $this->_userCollectionFactory = $userCollectionFactory;
        $this->_extendwareModule = $extendwareModule;
        $this->_configWriter = $configWriter;
        $this->scopeConfig = $scopeConfig;
        $this->logger = $logger;
        parent::__construct($context);
    }

    /**
     * @param $storeId
     *
     * @return string
     */
    public function getLanguageByStoreId($storeId)
    {
        return $language = $this->scopeConfig->getValue(
            self::DEFAULT_LOCALE,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @return string
     */
    public function getDeeplTranslatorApiUrl()
    {
        if ($this->getDeeplTranslatorApiSubscription() == 'free') {
            return self::DEEPL_API_URL_FREE;
        }

        return self::DEEPL_API_URL;
    }

    /**
     * @param $storeId
     *
     * @return bool
     */
    public function hasApiKey($storeId = null)
    {
        return !empty($this->getDeeplTranslatorApiKey($storeId));
    }

    /**
     * @param $storeId
     *
     * @return mixed
     */
    public function getDeeplTranslatorApiSubscription($storeId = null)
    {
        return $this->scopeConfig->getValue(
            self::DEEPL_API_SUBSCRIPTION,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param $storeId
     *
     * @return mixed
     */
    public function getDeeplTranslatorApiKey($storeId = null)
    {
        return $this->scopeConfig->getValue(
            self::DEEPL_API_KEY,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param $storeId
     *
     * @return mixed
     */
    public function getDeeplTranslatorApiIgnoretags($storeId = null)
    {
        return $this->scopeConfig->getValue(
            self::DEEPL_API_IGNORETAGS,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param $storeId
     *
     * @return mixed
     */
    public function getDeeplTranslatorHandleBackticks($storeId = null)
    {
        return $this->scopeConfig->getValue(
            self::DEEPL_API_HANDLE_BACKTICKS,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param $storeId
     *
     * @return mixed
     */
    public function getDeeplAllowedLangugesFromField($storeId = null)
    {
        return $this->scopeConfig->getValue(
            self::DEEPL_ALLOWED_LANG_PATH,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }

    /**
     * @param $storeId
     * @param mixed $value
     * @param mixed $path
     *
     * @return mixed
     */
    public function setDeeplAllowedLangugesFromApi($value, $path = self::DEEPL_ALLOWED_LANG_PATH)
    {
        $this->_configWriter->save($path, $value);
    }

    /**
     * @return string[]
     */
    public function getTranslatableProductAttributes()
    {
        $attributes = $this->scopeConfig->getValue(
            self::DEEPL_PRODUCT_ATTRIBUTES,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        ) ?? '';

        $attributes = explode(',', $attributes);

        return $attributes;
    }

    /**
     * @return string[]
     */
    public function getTranslatableCategoryAttributes()
    {
        $attributes = $this->scopeConfig->getValue(
            self::DEEPL_CATEGORY_ATTRIBUTES,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        ) ?? '';

        $attributes = explode(',', $attributes);

        return $attributes;
    }

    /**
     * @return string[]
     */
    public function getTranslatablePageAttributes()
    {
        $attributes = $this->scopeConfig->getValue(
            self::DEEPL_PAGE_ATTRIBUTES,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE
        ) ?? '';

        $attributes = explode(',', $attributes);

        return $attributes;
    }

    /**
     * @param $username
     *
     * @return false
     */
    public function getUserIdFromAdmin($username)
    {
        $userCollection = $this->_userCollectionFactory->create();
        $userCollection->addFieldToFilter('main_table.username', $username);

        if (!empty($userCollection)) {
            $userData = $userCollection->getFirstItem();

            return $userData->getUserId();
        }

        return false;
    }

    /**
     * @param $range
     *
     * @return array|false
     */
    public function verifyRange($range)
    {
        $rangeArray = explode('-', $range);
        $checkIfNumbers = $this->arrayHasOnlyInts($rangeArray);

        if (!empty($rangeArray) && count($rangeArray) === 2 && $checkIfNumbers) {
            $allProductIds = [];

            foreach (range($rangeArray[0], $rangeArray[1]) as $number) {
                $allProductIds[] = $number;
            }

            return $allProductIds;
        }

        return false;
    }
    /**
     * @param $array
     *
     * @return true|false
     */
    public function arrayHasOnlyInts($array) {
        return is_numeric(implode('',$array));
    }

    public function isModuleEnabled()
    {
        $module = $this->_extendwareModule->load(self::MODULE_NAME, \Extendware\Core\Api\Data\ExtendwareModuleInterface::MODULE_NAME);

        return $module->getModuleActive();
    }

    public function stringCleanup($string, $encryption = '')
    {
        $string = str_replace('/&gt', '/&gt;', $string);
        $string = $this->stringBackticksHandling($string);
        if ($encryption == self::HTML_CUSTOM_ENCODE) {
            $string = $this->stringBackticksHandling($string,  self::HTML_CUSTOM_ENCODE);
        }

        return $string;
    }

    /**
     * Handle Backticks in deepl API  request
     *
     * @return string
     */
    public function stringBackticksHandling($string, $encryption = '')
    {
        if ($this->getDeeplTranslatorHandleBackticks()) {
            // Maintain a list of any special characters not covered by ENT_QUOTES.
            $replacements = $this->specialCharacterReplacements;

            if ($encryption == self::HTML_CUSTOM_ENCODE) {
                $replacements = array_flip($replacements);
            }

            $string = strtr($string, $replacements);
        }

        return $string;
    }

    /**
     * Get a global configuration value
     *
     * @return mixed
     */
    public function getGlobalConfigValue()
    {
        return $this->scopeConfig->getValue(
            self::DEEPL_SOURCE_STORE_LOCALE,
            ScopeConfigInterface::SCOPE_TYPE_DEFAULT
        );
    }

    /**
     * Get the source language for translation based on the provided store ID.
     *
     * @param int|null $sourceStoreId
     * @return string|null
     */
    public function getSourceLanguage($sourceStoreId)
    {
        $sourceLanguage = null;
        // If no store is selected, set a default store ID
        if ($sourceStoreId !== null && $sourceStoreId !== self::DEEPL_AUTO_DETECT) {
            $sourceLanguage = $this->getLanguageByStoreId($sourceStoreId);
        }
        return $sourceLanguage;
    }

    /**
     * Get the source language for translation based on the provided store ID.
     *
     * @param int|null|string $selectedValue
     * @return array|null
     */
    public function getSourceSelection($selectedValue, $sectionModel, $attribute = 'translate_source')
    {
        $out = [];

        switch ($selectedValue) {
            case self::DEEPL_USE_CONFIG:
                $out['source'] = $this->getGlobalConfigValue();
                $out['source_lang'] = $this->getSourceLanguage($this->getGlobalConfigValue());
                break;
            case self::DEEPL_USE_ATTRIBUTE_VALUE:
                $dySource = $this->getGlobalConfigValue();

                if(!is_null($sectionModel->getData($attribute))){
                    $dySource = $sectionModel->getData($attribute);
                }
                if($dySource == self::DEEPL_USE_CONFIG){
                    $dySource = $this->getGlobalConfigValue();
                }
                $out['source'] = $dySource;
                $out['source_lang'] = $this->getSourceLanguage($dySource);
                break;
            default:
                $out['source'] = $selectedValue;
                $out['source_lang'] = $this->getSourceLanguage($selectedValue);
        }

        return $out;
    }

    /**
     * Retrieve the DeepL Translator Tag Handling configuration value.
     *
     * @param $storeId
     * @param $defaultValue
     *
     * @return mixed
     */
    public function getDeeplTranslatorTagHandling($storeId = null, $defaultValue = 'html')
    {
        $value = $this->scopeConfig->getValue(
            self::DEEPL_TAG_HANDLING,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value ?: $defaultValue;
    }

    /**
     * Retrieve the DeepL Translator Formality configuration value.
     *
     * @param int|null $storeId
     * @param string $defaultValue
     *
     * @return string
     */
    public function getDeeplFormality($storeId = null, $defaultValue = 'default')
    {
        $value = $this->scopeConfig->getValue(
            self::DEEPL_FORMALITY,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value ?: $defaultValue;
    }

    /**
     * Retrieve the DeepL Translator Dry Mode.
     *
     * @param int|null $storeId
     * @param string $defaultValue
     *
     * @return string
     */
    public function getDeeplDryMode($storeId = null, $defaultValue = '0')
    {
        $value = $this->scopeConfig->getValue(
            self::DEEPL_DRY,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value ?: $defaultValue;
    }

    /**
     * Retrieve the DeepL Translator Log.
     *
     * @param int|null $storeId
     * @param string $defaultValue
     *
     * @return string
     */
    public function getDeeplLogs($storeId = null, $defaultValue = '0')
    {
        $value = $this->scopeConfig->getValue(
            self::DEEPL_LOGS,
            \Magento\Store\Model\ScopeInterface::SCOPE_STORE,
            $storeId
        );

        return $value ?: $defaultValue;
    }

    /**
     * Add Deepl Logs
     *
     * @param sting $value
     * @param string $label
     *
     * @return string|bool
     */
    public function addDeeplLogs($value, $label = '')
    {
        if($this->getDeeplLogs()) {
            $this->logger->info($label, [$value]);

            return true;
        }

        return false;
    }
}
