<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import\Field;

use Amasty\ProductAttachment\Api\Data\FileInterface;

interface ImportFieldInterface
{
    public function getCode(): string;

    public function isRequired(): bool;

    public function generateFileValue(array $importData, int $storeId): mixed;

    public function processImportValue(array $row, FileInterface $file): void;
}
