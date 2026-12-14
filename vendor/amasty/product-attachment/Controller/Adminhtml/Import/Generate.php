<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Controller\Adminhtml\Import;

use Amasty\Base\Model\Serializer;
use Amasty\ProductAttachment\Controller\Adminhtml\Import;
use Amasty\ProductAttachment\Model\Import\Import as ImportModel;
use Amasty\ProductAttachment\Model\Import\ImportFieldsProcessor;
use Amasty\ProductAttachment\Model\Import\Repository;
use Magento\Backend\App\Action;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\Response\Http\FileFactory;
use Magento\Framework\Filesystem\Driver\File as CsvFile;
use Magento\Store\Model\Store;

class Generate extends Import
{
    public function __construct(
        private readonly Repository $repository,
        private readonly CsvFile $file,
        private readonly FileFactory $fileFactory,
        Action\Context $context,
        private readonly Serializer $serializer,
        private ?ImportFieldsProcessor $importFieldsProcessor = null
    ) {
        parent::__construct($context);
        $this->importFieldsProcessor ??= ObjectManager::getInstance()->get(ImportFieldsProcessor::class);
    }

    public function execute()
    {
        if (!($importId = $this->getRequest()->getParam('import_id'))
            || !($import = $this->repository->getById((int)$importId))
        ) {
            return $this->resultRedirectFactory->create()->setPath('*/*/');
        }

        $csvContent = $this->prepareFileContent($this->prepareFileData($import));

        return $this->fileFactory->create(
            'amfile_import_' . $importId . '.csv',
            $csvContent,
            DirectoryList::VAR_DIR,
            'application/octet-stream',
            strlen($csvContent)
        );
    }

    private function prepareFileData(ImportModel $import): array
    {
        $storeIds = [];
        if (empty($import->getStoreIds())) {
            $storeIds[] = Store::DEFAULT_STORE_ID;
        } else {
            $storeIds = $import->getStoreIds();
        }
        if (!in_array(Store::DEFAULT_STORE_ID, $storeIds, true)) {
            $storeIds = array_merge([Store::DEFAULT_STORE_ID], $storeIds);
        }

        $result = [$this->importFieldsProcessor->getFieldCodes()];
        $importFiles = $this->repository->getImportFilesByImportId($import->getImportId());
        $unserializedImportFiles = $this->serializer->unserialize($importFiles) ? : [];
        foreach ($unserializedImportFiles as $importFile) {
            foreach ($storeIds as $storeId) {
                $result[] = $this->importFieldsProcessor->processFileRow($importFile, (int)$storeId);
            }
        }

        return $result;
    }

    private function prepareFileContent(array $fileData): string
    {
        $resource = $this->file->fileOpen('php://memory', 'a+');
        foreach ($fileData as $row) {
            $this->file->filePutCsv($resource, $row);
        }

        $csvContent = '';
        $this->file->fileSeek($resource, 0);
        while (!$this->file->endOfFile($resource)) {
            $csvContent .= $this->file->fileRead($resource, 1024);
        }

        return $csvContent;
    }
}
