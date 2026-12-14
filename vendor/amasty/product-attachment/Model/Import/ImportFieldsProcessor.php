<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import;

use Amasty\ProductAttachment\Api\Data\FileInterface;

class ImportFieldsProcessor
{
    public function __construct(
        private readonly ImportFieldsPool $pool
    ) {
    }

    /**
     * @return array<string>
     */
    public function getFieldCodes(bool $required = false): array
    {
        $allFields = $this->pool->getAll();
        if ($required) {
            $allFields = array_filter($allFields, static fn ($field) => $field->isRequired());
        }

        return array_map(static fn ($field) => $field->getCode(), $allFields);
    }

    public function processFileRow(array $importData, int $storeId): array
    {
        $result = [];
        foreach ($this->pool->getAll() as $field) {
            $result[(string)$field->getCode()] = $field->generateFileValue($importData, $storeId);
        }

        return $result;
    }

    public function processImportRow(array $rowData, FileInterface $file): void
    {
        foreach ($this->pool->getAll() as $field) {
            $field->processImportValue($rowData, $file);
        }
    }
}
