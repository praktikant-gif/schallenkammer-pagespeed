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
use Magento\Cms\Api\Data\PageInterfaceFactory;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Framework\Exception\InputException;
use Magento\Store\Model\StoreManagerInterface;

class Page
{
    /**
     * @var PageRepositoryInterface
     */
    protected $_pageRepository;

    /**
     * @var PageInterfaceFactory
     */
    protected $_pageInterfaceFactory;

    /**
     * @var translatorHelper
     */
    protected $_translatorHelper;

    /**
     * @var TranslatorInterface
     */
    protected $_translateApi;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager;

    public function __construct(
        PageRepositoryInterface $pageRepository,
        PageInterfaceFactory    $pageInterfaceFactory,
        translatorHelper        $translatorHelper,
        TranslatorInterface     $translateApi,
        StoreManagerInterface   $storeManager
    )
    {
        $this->_pageRepository = $pageRepository;
        $this->_pageInterfaceFactory = $pageInterfaceFactory;
        $this->_translatorHelper = $translatorHelper;
        $this->_translateApi = $translateApi;
        $this->_storeManager = $storeManager;
    }

    /**
     * @param $pageId
     * @param $storeId
     * @param mixed $pageId
     * @param mixed $pageId
     *
     * @return void
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     *
     */
    public function translatePage($pageId, $storeId)
    {
        if (!is_numeric($storeId)) {
            throw new InputException(__('Please provide store ID in numeric value'));
        }

        $sourcePage = $this->_pageRepository->getById($pageId);
        $destinationLanguage = $this->_translatorHelper->getLanguageByStoreId($storeId);
        $sourceStoreId = $this->_translatorHelper->getGlobalConfigValue();
        $sourceLanguage = $this->_translatorHelper->getSourceLanguage($sourceStoreId);

        if ($destinationLanguage == $sourceLanguage) {
            throw new InputException(__('Source language and the target language must be different.'));
        }

        $destinationPage = $this->_pageInterfaceFactory->create();
        $identifier = $sourcePage->getUniqueIdentifier() ? $sourcePage->getUniqueIdentifier() : $sourcePage->getIdentifier();
        $existingPage = $destinationPage
            ->setStoreId($storeId)
            ->load($identifier, 'unique_identifier');

        $pageAttributes = $this->_translatorHelper->getTranslatablePageAttributes();
        // If the page already exists, then go ahead and re-translate it.
        if ($existingPage->getId() && ($existingPage->getId() != $sourcePage->getId())) {
            $existingPage = $this->updatePageTranslation($pageAttributes, $sourcePage, $existingPage, $destinationLanguage, $sourceLanguage);
            $existingPage->setUniqueIdentifier($identifier);
            // Save the updated page translation
            $this->_pageRepository->save($existingPage);
            return;
        }

        $destinationPage
            ->setData($sourcePage->getData())
            ->setPageId(null)
            ->setUniqueIdentifier($identifier)
            ->setStoreId($storeId)
            ->setStores([$storeId]);

        $destinationPage = $this->updatePageTranslation($pageAttributes, $sourcePage, $existingPage, $destinationLanguage, $sourceLanguage);

        //remove store code start
        if (isset($sourcePage->getStoreId()[0]) && $sourcePage->getStoreId()[0] == 0) {
            $stores = $this->_storeManager->getStores();

            foreach ($stores as $store) {
                $storeIds[] = $store->getId();
            }
        } else {
            $storeIds = $sourcePage->getStoreId();
        }
        $sourcePage->setStoreId(array_diff($storeIds, [$storeId]));

        //If there is no translation identifier in the source page, populate it from Identifier field.
        if (!$sourcePage->getUniqueIdentifier()) {
            $sourcePage->setUniqueIdentifier($identifier);
        }
        $this->_pageRepository->save($sourcePage);
        $this->_pageRepository->save($destinationPage);
    }

    /**
     * Update the translation of existing page's attributes.
     *
     * @param $page
     * @param $destinationLanguage
     * @param $sourceLanguage
     * @return void
     */
    private function updatePageTranslation($pageAttributes, $sourcePage, $existingPage, $destinationLanguage, $sourceLanguage)
    {
        foreach ($pageAttributes as $pageAttribute) {
            $data = $sourcePage->getData($pageAttribute);

            if ($data) {
                $translatedText = $this->_translateApi->translate($data, $destinationLanguage, $sourceLanguage);
                $existingPage->setData($pageAttribute, $translatedText);
            }
        }

        return $existingPage;
    }
}
