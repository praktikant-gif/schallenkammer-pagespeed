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

class IncludeInOrder implements ImportFieldInterface
{
    public function getCode(): string
    {
        return FileInterface::INCLUDE_IN_ORDER;
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        if ($storeId === Store::DEFAULT_STORE_ID) {
            return (int)($importData[FileInterface::INCLUDE_IN_ORDER] ?? '');
        }

        return '';
    }

    public function processImportValue(array $row, FileInterface $file): void
    {
        if ($row[FileInterface::INCLUDE_IN_ORDER] !== '' && $row[FileInterface::INCLUDE_IN_ORDER] !== null) {
            $file->setIsIncludeInOrder(!empty($row[FileInterface::INCLUDE_IN_ORDER]));
        } else {
            $file->setData(FileInterface::INCLUDE_IN_ORDER, null);
        }
    }
}
