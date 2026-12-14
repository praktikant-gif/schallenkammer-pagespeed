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

class Categories implements ImportFieldInterface
{
    public function getCode(): string
    {
        return FileInterface::CATEGORIES;
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        return '';
    }

    public function processImportValue(array $row, FileInterface $file): void
    {
        if ($row[FileInterface::CATEGORIES] !== '' && $row[FileInterface::CATEGORIES] !== null) {
            $categories = explode(',', $row[FileInterface::CATEGORIES]);
            foreach ($categories as &$category) {
                $category = (int)$category;
            }
            unset($category);
            $file->setData(FileInterface::CATEGORIES, array_unique($categories));
        } else {
            $file->setData(FileInterface::CATEGORIES, null);
            $file->setData('use_default_categories', true);
        }
    }
}
