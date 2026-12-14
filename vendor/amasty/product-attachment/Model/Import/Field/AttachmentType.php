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

class AttachmentType implements ImportFieldInterface
{
    public function getCode(): string
    {
        return FileInterface::ATTACHMENT_TYPE;
    }

    public function isRequired(): bool
    {
        return true;
    }

    public function generateFileValue(array $importData, int $storeId): mixed
    {
        return (int)($importData[FileInterface::ATTACHMENT_TYPE] ?? null);
    }

    public function processImportValue(array $row, FileInterface $file): void
    {
        $file->setAttachmentType($row[FileInterface::ATTACHMENT_TYPE]);
    }
}
