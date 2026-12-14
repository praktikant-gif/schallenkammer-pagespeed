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

class Label implements ImportFieldInterface
{
    public function getCode(): string
    {
        return FileInterface::LABEL;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        if ($storeId === Store::DEFAULT_STORE_ID) {
            return $importData[FileInterface::LABEL] ?? '';
        }

        return '';
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function processImportValue(array $row, FileInterface $file): void
    {
        if (!empty($row[FileInterface::LABEL])) {
            $file->setLabel($row[FileInterface::LABEL]);
        } else {
            $file->setLabel(null);
        }
    }
}
