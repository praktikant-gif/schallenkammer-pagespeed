<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import\Field;

use Amasty\ProductAttachment\Api\Data\FileInterface;
use Magento\Catalog\Api\Data\ProductInterface;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\EntityManager\MetadataPool;

class ProductSkus implements ImportFieldInterface
{
    public const CODE = 'product_skus';

    public function __construct(
        private readonly CollectionFactory $collectionFactory,
        private readonly MetadataPool $metadataPool
    ) {
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function getCode(): string
    {
        return self::CODE;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        return '';
    }

    public function processImportValue(array $row, FileInterface $file): void
    {
        if (isset($row[self::CODE]) && $row[self::CODE] !== '') {
            $productSkus = explode(',', $row[self::CODE]);
            $idField = $this->metadataPool->getMetadata(ProductInterface::class)->getIdentifierField();
            $collection = $this->collectionFactory->create();
            $collection->addAttributeToSelect([$idField, 'sku'])->addFieldToFilter('sku', ['in' => $productSkus]);
            $productIds = array_column($collection->getData(), $idField);
            if (!empty($productIds)) {
                $this->setFileProducts($file, $productIds);
            }
        }
    }

    private function setFileProducts(FileInterface $file, array $products): void
    {
        if (is_array($file->getData(FileInterface::PRODUCTS))) {
            $products = array_merge($file->getData(FileInterface::PRODUCTS), $products);
        }

        $file->setData(FileInterface::PRODUCTS, $products);
        $file->setData('use_default_products', false);
    }
}
