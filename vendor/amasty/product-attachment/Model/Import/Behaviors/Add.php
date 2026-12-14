<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import\Behaviors;

use Amasty\Base\Model\Import\Behavior\BehaviorInterface;
use Amasty\Base\Model\Serializer;
use Amasty\ProductAttachment\Api\Data\FileInterface;
use Amasty\ProductAttachment\Api\Data\FileInterfaceFactory;
use Amasty\ProductAttachment\Api\FileRepositoryInterface;
use Amasty\ProductAttachment\Controller\Adminhtml\RegistryConstants;
use Amasty\ProductAttachment\Exceptions\NoImportFileIdException;
use Amasty\ProductAttachment\Model\Import\Behaviors\FileType\TypeProcessorProvider;
use Amasty\ProductAttachment\Model\Import\Behaviors\Storage\ImportMappingsStorage;
use Amasty\ProductAttachment\Model\Import\Import as ImportModel;
use Amasty\ProductAttachment\Model\Import\ImportFieldsProcessor;
use Amasty\ProductAttachment\Model\Import\ImportProcess;
use Amasty\ProductAttachment\Model\Import\Relation\FileType\ImportFile;
use Amasty\ProductAttachment\Model\Import\Repository as ImportRepository;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\DataObject;
use Magento\Framework\Filesystem\Io\File;
use Magento\Framework\Registry;

class Add implements BehaviorInterface
{
    /**
     * @var bool
     */
    private bool $isCounted = false;

    public function __construct(
        private readonly FileInterfaceFactory $fileFactory,
        private readonly FileRepositoryInterface $fileRepository,
        private readonly ?ProductRepositoryInterface $productRepository, //@deprecated
        private readonly ?File $file, // @deprecated
        private readonly Registry $registry,
        private readonly ImportRepository $importRepository,
        private readonly Serializer $serializer,
        private readonly TypeProcessorProvider $typeProcessorProvider,
        private ?ImportFieldsProcessor $importFieldsProcessor = null,
        private ?ImportMappingsStorage $importMappingsStorage = null
    ) {
        $this->importFieldsProcessor ??= ObjectManager::getInstance()->get(ImportFieldsProcessor::class);
        $this->importMappingsStorage ??= ObjectManager::getInstance()->get(ImportMappingsStorage::class);
    }

    public function execute(array $importData): ?DataObject
    {
        if (empty($importData[0])) {
            return null;
        }
        $this->initFileIdsPath($importData);

        foreach ($importData as $row) {
            $file = $this->fileFactory->create();
            try {
                $this->importFieldsProcessor->processImportRow($row, $file);
            } catch (NoImportFileIdException $e) {
                return null;
            }
            $file = $this->fileRepository->saveAll(
                $file,
                [RegistryConstants::STORE => (int)$row['store_id']]
            );

            $importFileId = (int)$row[ImportModel::IMPORT_FILE_ID];
            if (!$this->importMappingsStorage->getMappingIds($importFileId)) {
                $this->importMappingsStorage->addMappingId($importFileId, $file->getFileId());
            }
        }

        if ($this->isCounted === false) {
            $resultImportObject = new DataObject();
            $resultImportObject->setCountItemsCreated(count($this->importMappingsStorage->getImportFileIdsPath()));
            $this->isCounted = true;

            return $resultImportObject;
        }

        return null;
    }

    /**
     * @deprecated backward compatibility
     * @see \Amasty\ProductAttachment\Model\Import\Field\ProductSkus::setFileProducts
     */
    public function setFileProducts($file, $products)
    {
        if (is_array($file->getData(FileInterface::PRODUCTS))) {
            $products = array_merge($file->getData(FileInterface::PRODUCTS), $products);
        }

        $file->setData(FileInterface::PRODUCTS, $products);
        $file->setData('use_default_products', false);
    }

    private function initFileIdsPath(array $importData): void
    {
        if (empty($this->importMappingsStorage->getImportFileIdsPath())) {
            $importFiles = $this->importRepository
                ->getImportFilesByImportId((int)$importData[0][ImportModel::IMPORT_ID]);
            $unserializedImportFiles = $this->serializer->unserialize($importFiles) ?: [];
            foreach ($unserializedImportFiles as $row) {
                $processor = $this->typeProcessorProvider->getProcessorByType(
                    (int)$row[FileInterface::ATTACHMENT_TYPE]
                );
                $this->importMappingsStorage->addImportFileIdsPath(
                    (int)$row[ImportFile::FILE_ID],
                    $processor->getFilePath($row)
                );
            }

            if (!$this->registry->registry(ImportProcess::IMPORT_ID_REGISTRY_KEY)) {
                $this->registry->register(
                    ImportProcess::IMPORT_ID_REGISTRY_KEY,
                    (int)$importData[0][ImportModel::IMPORT_ID]
                );
            }
        }
    }
}
