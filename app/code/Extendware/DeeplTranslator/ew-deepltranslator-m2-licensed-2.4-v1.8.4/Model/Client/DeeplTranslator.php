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
namespace Extendware\DeeplTranslator\Model\Client;

use Extendware\DeeplTranslator\Api\TranslatorInterface;
use Extendware\DeeplTranslator\Helper\Data as translatorHelper;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Serialize\Serializer\Json as jsonSerializer;
use Magento\Framework\Event\ManagerInterface;
use Laminas\Http\Client as LaminasClient;
use Zend\Http\Client as ZendClient;

/**
 *
 */
class DeeplTranslator implements TranslatorInterface
{

    const XML_API_TRANSLATE = 'translate';

    const XML_API_LANGUAGES = 'languages';

    const XML_API_USAGE = 'usage';
    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @var Laminas\Http\Client|Zend\Http\Client
     */
    protected $_client;

    /**
     * @var jsonSerializer
     */
    protected $_jsonSerializer;

    /**
     * @var ManagerInterface
     */
    protected $_eventManager;

    /**
     * @param translatorHelper $translatorHelper
     * @param jsonSerializer $jsonSerializer
     * @param ManagerInterface $eventManager
     */
    public function __construct(
        translatorHelper $translatorHelper,
        jsonSerializer $jsonSerializer,
        ManagerInterface $eventManager
    ) {
        $this->_translatorHelper = $translatorHelper;
        $this->_jsonSerializer = $jsonSerializer;
        $this->_eventManager = $eventManager;
        $this->initializeClient();
    }

    /**
     * @param $string
     * @param $targetLanguage
     * @param $sourceLanguage
     *
     * @throws LocalizedException
     *
     * @return mixed
     */
    public function translate($string, $targetLanguage, $sourceLanguage = null)
    {
        $targetLanguageRaw = $targetLanguage;
        $sourceLanguageRaw = $sourceLanguage;
        // Deepl Dry Mode check
        if($this->_translatorHelper->getDeeplDryMode()) {

            return $string;
        }

        $string = $this->_translatorHelper->stringCleanup($string, translatorHelper::HTML_CUSTOM_ENCODE);

        if (in_array(strtoupper($targetLanguage), translatorHelper::DEEPL_MULTI_COUNTRY_LANGUAGES)) {
            $targetLanguage = str_replace('_', '-', strtoupper($targetLanguage));
        } else {
            $targetLanguage = $this->extractLocale($targetLanguage);
        }

        if (!in_array($targetLanguage, $this->_translatorHelper::DEEPL_LANGUAGES)) {
            throw new LocalizedException(__('Target Language is not available!'));
        }

        // Retrieve the tag handling configuration value using the helper method.
        $tagHandling = $this->_translatorHelper->getDeeplTranslatorTagHandling();
        $formality = $this->_translatorHelper->getDeeplFormality();

        $apiClient = $this->getClient();
        $apiRequest = $this->getApiRequest();
        $apiPost = $apiRequest->getPost();
        $apiPost->set('text', $string)
            ->set('target_lang', $targetLanguage)
            ->set('preserve_formatting', '1')
            ->set('tag_handling', $tagHandling)
            ->set('formality', $formality);

        if ($this->_translatorHelper->getDeeplTranslatorApiIgnoretags()) {
            $ignoreTags = explode(',', $this->_translatorHelper->getDeeplTranslatorApiIgnoretags());
            $apiPost->set('ignore_tags', $ignoreTags);
        }

        if (!empty($sourceLanguage)) {
            $sourceLanguage = strtoupper(strstr($sourceLanguage, '_', true));
            $apiPost->set('source_lang', $sourceLanguage);
        }

        $this->_eventManager->dispatch(
            'deepl_translate_param_set',
            [
                'apiPost' => $apiPost,
                'targetLanguage' => $targetLanguageRaw,
                'sourceLanguage' => $sourceLanguageRaw
            ]
        );

        $apiRequest->setPost($apiPost);
        $apiResult = $apiClient->send($apiRequest);
        $this->_translatorHelper->addDeeplLogs($apiPost, 'Deepl Request: ');

        if ($this->_hasError($apiResult)) {
            $this->_handleError($apiResult);
        }

        $translate = json_decode($apiResult->getBody(), true);

        if (!isset($translate['translations'][0]['text'])) {
            throw new LocalizedException(__('Translation is empty.'));
        }
        $this->_translatorHelper->addDeeplLogs($translate['translations'][0]['text'], 'Deepl Response: ');
        $translatedText = $translate['translations'][0]['text'];
        $translatedText = $this->_translatorHelper->stringCleanup($translatedText);

        return $translatedText;
    }

    /**
     * @return mixed
     */
    public function availableLanguages()
    {
        $apiClient = $this->getClient();
        $apiRequest = $this->getApiRequest(self::XML_API_LANGUAGES);
        $apiPost = $apiRequest->getPost();
        $apiRequest->setPost($apiPost);
        $apiResult = $apiClient->send($apiRequest);

        if ($this->_hasError($apiResult)) {
            $this->_handleError($apiResult);
        }

        return $this->_jsonSerializer->unserialize($apiResult->getBody());
    }

    /**
     * @return mixed
     */
    public function getDeeplUsageInformation()
    {
        $apiClient = $this->getClient();
        $apiRequest = $this->getApiRequest(self::XML_API_USAGE);
        $apiPost = $apiRequest->getPost();
        $apiRequest->setPost($apiPost);
        $apiResult = $apiClient->send($apiRequest);

        if ($this->_hasError($apiResult)) {
            $this->_handleError($apiResult);
        }

        return $this->_jsonSerializer->unserialize($apiResult->getBody());
    }

    /**
     * @param $response
     *
     * @return bool
     */
    protected function _hasError($response)
    {
        $statusCode = $response->getStatusCode();

        return !($statusCode >= 200 && $statusCode < 300);
    }

    /**
     * @param $response
     *
     * @throws LocalizedException
     *
     * @return mixed
     */
    protected function _handleError($response)
    {
        $status = $response->getStatusCode();

        if ($status == 400) {
            throw new LocalizedException(__('There has been issue with your parameters.'));
        } elseif ($status == 403) {
            throw new LocalizedException(__('Authorization failed. please check auth_key'));
        } elseif ($status == 413) {
            throw new LocalizedException(__('Request Entity size exceeds.'));
        } elseif ($status == 429) {
            throw new LocalizedException(__('Too many requests. Please wait and try again'));
        } elseif ($status == 456) {
            throw new LocalizedException(__('Quota exceeded.'));
        }

        throw new LocalizedException(__('Status %1. %2.', $status, $response->getReasonPhrase()));
    }

    /**
     * @return Client
     */
    protected function getClient()
    {
        return $this->_client->setOptions(
            [
                'timeout' => '30',
            ]
        );
    }

    /**
     * @param $section
     * @param $method
     * @return mixed
     */
    protected function getApiRequest($section = self::XML_API_TRANSLATE, $method = \Magento\Webapi\Model\Rest\Config::HTTP_METHOD_POST)
    {
        $apiClient = $this->getClient();
        $apiRequest = $apiClient->getRequest();

        $apiRequest->setMethod($method)
            ->setUri($this->_translatorHelper->getDeeplTranslatorApiUrl() . $section)
            ->getHeaders()->addHeaderLine(
                'Authorization', 'DeepL-Auth-Key ' . $this->_translatorHelper->getDeeplTranslatorApiKey()
            );

        return $apiRequest;
    }

    /**
     * Extracts the language code from the locale (e.g., 'en' from 'en_US').
     *
     * @param string $localeId
     * @return string
     */
    protected function extractLocale(string $storeLanguage): string
    {
        return strtoupper($storeLanguage ? strstr($storeLanguage, '_', true) : '');
    }

    /**
     * Initializes HTTP client based on available classes.
     *
     * @return void
     */
    private function initializeClient(): void
    {
        $this->_client = class_exists(LaminasClient::class)
            ? new LaminasClient()
            : new ZendClient();
    }
}
