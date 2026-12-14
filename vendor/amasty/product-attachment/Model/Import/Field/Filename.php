<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import\Field;

use Amasty\ProductAttachment\Api\Data\FileInterface;
use Amasty\ProductAttachment\Model\Import\Import;
use Magento\Store\Model\Store;

class Filename implements ImportFieldInterface
{
    public function getCode(): string
    {
        return FileInterface::FILENAME;
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        if ($storeId === Store::DEFAULT_STORE_ID) {
            return $importData[FileInterface::FILENAME] ?? '';
        }

        return '';
    }

    public function processImportValue(array $row, FileInterface $file): void
    {
        if (!empty($row[FileInterface::FILENAME])) {
            $file->setFileName($row[FileInterface::FILENAME]);
        } else {
            $file->setFileName(null);
        }
    }
}
