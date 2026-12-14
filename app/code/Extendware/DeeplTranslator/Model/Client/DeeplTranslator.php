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
use Psr\Log\LoggerInterface;

class DeeplTranslator implements TranslatorInterface
{
    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @var Laminas\Http\Client|Zend\Http\Client
     */
    protected $_client;

    /**
     * @var
     */
    protected $_usage;

    /**
     * @var LoggerInterface
     */
    private $_logger;

    /**
     * @param translatorHelper $translatorHelper
     * @param LoggerInterface $logger
     */
    public function __construct(
        translatorHelper $translatorHelper,
        LoggerInterface $logger
    ) {
        $this->_translatorHelper = $translatorHelper;
        $this->_logger = $logger;

        if (class_exists('\Laminas\Http\Client')) {
            $this->_client = new \Laminas\Http\Client();
        } else {
            $this->_client = new \Zend\Http\Client();
        }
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
        $string = $this->_translatorHelper->stringCleanup($string, translatorHelper::HTML_CUSTOM_ENCODE);

        if (in_array(strtoupper($targetLanguage), translatorHelper::DEEPL_MULTI_COUNTRY_LANGUAGES)) {
            $targetLanguage = str_replace('_', '-', strtoupper($targetLanguage));
        } else {
            $targetLanguage = strtoupper(strstr($targetLanguage, '_', true));
        }

        $apiClient = $this->getClient();

        if (class_exists('\\Laminas\Http\Request')) {
            $apiRequest = $apiClient->getRequest()
                ->setUri($this->_translatorHelper->getDeeplTranslatorApiUrl() . 'translate')
                ->setMethod(\Laminas\Http\Request::METHOD_POST);
        } else {
            $apiRequest = $apiClient->getRequest()
                ->setUri($this->_translatorHelper->getDeeplTranslatorApiUrl() . 'translate')
                ->setMethod(\Zend\Http\Request::METHOD_POST);
        }

        if (!in_array($targetLanguage, $this->_translatorHelper::DEEPL_LANGUAGES)) {
            throw new LocalizedException(__('Target Language is not available!'));
        }

        // Retrieve the tag handling configuration value using the helper method.
        $tagHandling = $this->_translatorHelper->getDeeplTranslatorTagHandling();
        $formality = $this->_translatorHelper->getDeeplFormality();

        $apiPost = $apiRequest->getPost();
        $apiPost->set('auth_key', $this->_translatorHelper->getDeeplTranslatorApiKey())
            ->set('text', $string)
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

        $apiRequest->setPost($apiPost);
        $apiResult = $apiClient->send($apiRequest);

        $this->_logger->info('Deepl Request>>>>', [$apiPost]);

        if ($this->_hasError($apiResult)) {
            $this->_handleError($apiResult);
        }

        $translate = json_decode($apiResult->getBody(), true);

        if (!isset($translate['translations'][0]['text'])) {
            throw new LocalizedException(__('Translation is empty.'));
        }
        $this->_logger->info('Deepl Response>>>>', [$translate['translations'][0]['text']]);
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

        if (class_exists('\\Laminas\Http\Request')) {
            $apiRequest = $apiClient->getRequest()
                ->setUri($this->_translatorHelper->getDeeplTranslatorApiUrl() . 'languages')
                ->setMethod(\Laminas\Http\Request::METHOD_POST);
        } else {
            $apiRequest = $apiClient->getRequest()
                ->setUri($this->_translatorHelper->getDeeplTranslatorApiUrl() . 'languages')
                ->setMethod(\Zend\Http\Request::METHOD_POST);
        }

        $apiPost = $apiRequest->getPost();
        $apiPost->set('auth_key', $this->_translatorHelper->getDeeplTranslatorApiKey());

        $apiRequest->setPost($apiPost);
        $apiResult = $apiClient->send($apiRequest);

        $this->_logger->info('Deepl language Request', [$apiPost]);
        $this->_logger->info('Deepl language Response', [$apiResult]);

        if ($this->_hasError($apiResult)) {
            $this->_handleError($apiResult);
        }

        return $languages = json_decode($apiResult->getBody(), true);
    }

    /**
     * @param $response
     *
     * @return bool
     */
    protected function _hasError($response)
    {
        return $response->getStatusCode() != 200;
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
    private function getClient()
    {
        return $this->_client->setOptions(
            [
                'timeout' => '30',
            ]
        );
    }
}
