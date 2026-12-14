<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import\Field;

use Amasty\ProductAttachment\Api\Data\FileInterface;
use Amasty\ProductAttachment\Exceptions\NoImportFileIdException;
use Amasty\ProductAttachment\Model\Import\Behaviors\FileType\TypeProcessorProvider;
use Amasty\ProductAttachment\Model\Import\Behaviors\Storage\ImportMappingsStorage;
use Amasty\ProductAttachment\Model\Import\Import;
use Amasty\ProductAttachment\Model\Import\Import as ImportModel;

class ImportId implements ImportFieldInterface
{
    public function __construct(
        private readonly TypeProcessorProvider $typeProcessorProvider,
        private readonly ImportMappingsStorage $importMappingsStorage
    ) {
    }

    public function getCode(): string
    {
        return Import::IMPORT_ID;
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        return $importData[Import::IMPORT_ID] ?? null;
    }

    /**
     * @param array $row
     * @param FileInterface $file
     * @return void
     * @throws NoImportFileIdException
     */
    public function processImportValue(array $row, FileInterface $file): void
    {
        $importFileId = (int)$row[ImportModel::IMPORT_FILE_ID];
        if ($fileId = $this->importMappingsStorage->getMappingIds($importFileId)) {
            $file->setFileId($fileId);
        } else {
            if (!($fileIdPath = $this->importMappingsStorage->getImportFileIdsPath($importFileId))) {
                throw new NoImportFileIdException('No import file id provided');
            }
            $processor = $this->typeProcessorProvider->getProcessorByType((int)$row[FileInterface::ATTACHMENT_TYPE]);
            $processor->setFilePath($file, $fileIdPath);
        }
    }
}
