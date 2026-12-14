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

class CustomerGroups implements ImportFieldInterface
{
    public function getCode(): string
    {
        return FileInterface::CUSTOMER_GROUPS;
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        if ($storeId === Store::DEFAULT_STORE_ID) {
            return $importData[FileInterface::CUSTOMER_GROUPS] ?? '';
        }

        return '';
    }

    public function processImportValue(array $row, FileInterface $file): void
    {
        if ($row[FileInterface::CUSTOMER_GROUPS] !== '' && $row[FileInterface::CUSTOMER_GROUPS] !== null) {
            $customerGroups = array_map('intval', explode(',', $row[FileInterface::CUSTOMER_GROUPS]));
            $file->setData(FileInterface::CUSTOMER_GROUPS . '_output', implode(',', $customerGroups));
        } else {
            $file->setData(FileInterface::CUSTOMER_GROUPS . '_output', null);
        }
    }
}
