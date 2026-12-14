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

class Products implements ImportFieldInterface
{
    public function getCode(): string
    {
        return FileInterface::PRODUCTS;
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
        if ($row[FileInterface::PRODUCTS] !== '' && $row[FileInterface::PRODUCTS] !== null) {
            $products = explode(',', $row[FileInterface::PRODUCTS]);
            foreach ($products as &$product) {
                $product = (int)$product;
            }
            unset($product);
            $file->setData(FileInterface::PRODUCTS, array_unique($products));
        } else {
            $file->setData(FileInterface::PRODUCTS, null);
            $file->setData('use_default_products', true);
        }
    }
}
