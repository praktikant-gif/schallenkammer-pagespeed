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
use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Cms\Api\Data\BlockInterfaceFactory;
use Magento\Framework\Exception\InputException;
use Magento\Store\Model\StoreManagerInterface;

class Block
{
    /**
     * @var BlockRepositoryInterface
     */
    protected $_blockRepository;

    /**
     * @var BlockInterfaceFactory
     */
    protected $_blockInterfaceFactory;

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
        BlockRepositoryInterface $blockRepository,
        BlockInterfaceFactory $blockInterfaceFactory,
        translatorHelper $translatorHelper,
        TranslatorInterface $translateApi,
        StoreManagerInterface $storeManager
    ) {
        $this->_blockRepository = $blockRepository;
        $this->_blockInterfaceFactory = $blockInterfaceFactory;
        $this->_translatorHelper = $translatorHelper;
        $this->_translateApi = $translateApi;
        $this->_storeManager = $storeManager;
    }

    /**
     * @param $blockId
     * @param $storeId
     * @param mixed $blockId
     * @param mixed $blockId
     *
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     *
     * @return void
     */
    public function translateBlock($blockId, $storeId)
    {
        $assigeBlockId = null;
        if (!is_numeric($storeId)) {
            throw new InputException(__('Please provide store ID in numeric value'));
        }

        $sourceBlock = $this->_blockRepository->getById($blockId);
        $destinationLanguage = $this->_translatorHelper->getLanguageByStoreId($storeId);

        $sourceStoreId = $this->_translatorHelper->getGlobalConfigValue();
        $sourceLanguage = $this->_translatorHelper->getSourceLanguage($sourceStoreId);

        if ($destinationLanguage == $sourceLanguage) {
            throw new InputException(__('Source language and the target language must be different.'));
        }

        $destinationBlock = $this->_blockInterfaceFactory->create();

        $identifier = $sourceBlock->getData('identifier');
        $existingBlock = $destinationBlock
            ->setStoreId($storeId)
            ->load($identifier, 'identifier');
        $blockAttributes = ['title', 'content'];
        // If the page already exists, then go ahead and re-translate it.
        if ($existingBlock->getId() != $sourceBlock->getId()) {
            $existingBlock = $this->updateBlockTranslation($blockAttributes, $sourceBlock, $existingBlock, $destinationLanguage, $sourceLanguage);
            // Save the updated block translation
            $existingBlock->setIdentifier($identifier);
            $this->_blockRepository->save($existingBlock);

            return;
        } else {
            $assigeBlockId = $existingBlock->getId();
        }

        $destinationBlock->setData($sourceBlock->getData())->setBlockId($assigeBlockId)->setStoreId($storeId)->setStores([$storeId]);
        $destinationBlock = $this->updateBlockTranslation($blockAttributes, $sourceBlock, $destinationBlock, $destinationLanguage, $sourceLanguage);

        //remove store code start
        if (isset($sourceBlock->getStoreId()[0]) && $sourceBlock->getStoreId()[0] == 0) {
            $stores = $this->_storeManager->getStores();

            foreach ($stores as $store) {
                $storeIds[] = $store->getId();
            }
        } else {
            $storeIds = $sourceBlock->getStoreId();
        }

        if ($storeIds) {
            $sourceBlock->setStoreId(array_diff($storeIds, [$storeId]));
            $sourceBlock->setStores(array_diff($storeIds, [$storeId]));
        } else {
            $sourceBlock->setStoreId($sourceStoreId);
            $sourceBlock->setStores($sourceStoreId);
        }
        //remove store code end

        // check if both store are same
        if (is_null($assigeBlockId)) {
            $this->_blockRepository->save($sourceBlock);
        }

        $this->_blockRepository->save($destinationBlock);
    }

    /**
     * @param $blockAttributes
     * @param $page
     * @param $destinationLanguage
     * @param $sourceLanguage
     * @return void
     */
    private function updateBlockTranslation($blockAttributes, $sourceBlock, $existingBlock, $destinationLanguage, $sourceLanguage)
    {
        foreach ($blockAttributes as $blockAttribute) {
            $data = $sourceBlock->getData($blockAttribute);

            if ($data) {
                $translatedText = $this->_translateApi->translate($data, $destinationLanguage, $sourceLanguage);

                $existingBlock->setData($blockAttribute, $translatedText);
            }
        }

        return $existingBlock;
    }
}
