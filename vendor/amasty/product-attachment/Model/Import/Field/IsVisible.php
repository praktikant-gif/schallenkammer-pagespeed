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

class IsVisible implements ImportFieldInterface
{
    public function getCode(): string
    {
        return FileInterface::IS_VISIBLE;
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        if ($storeId === Store::DEFAULT_STORE_ID) {
            return (int)($importData[FileInterface::IS_VISIBLE] ?? '');
        }

        return '';
    }

    public function processImportValue(array $row, FileInterface $file): void
    {
        if ($row[FileInterface::IS_VISIBLE] !== '' && $row[FileInterface::IS_VISIBLE] !== null) {
            $file->setIsVisible(!empty($row[FileInterface::IS_VISIBLE]));
        } else {
            $file->setData(FileInterface::IS_VISIBLE, null);
        }
    }
}
