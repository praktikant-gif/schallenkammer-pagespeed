<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import\Behaviors\Storage;

class ImportMappingsStorage
{
    /**
     * @var array<int, int>
     */
    private array $mappingIds = [];

    /**
     * @var array<int, string>
     */
    private array $importFileIdsPath = [];

    public function addMappingId(int $importFileId, int $fileId): void
    {
        $this->mappingIds[$importFileId] = $fileId;
    }

    /**
     * @param int|null $importFileId
     * @return int|array|null
     */
    public function getMappingIds(?int $importFileId = null): mixed
    {
        if ($importFileId) {
            return $this->mappingIds[$importFileId] ?? null;
        }

        return $this->mappingIds;
    }

    public function addImportFileIdsPath(int $importFileId, string $path): void
    {
        $this->importFileIdsPath[$importFileId] = $path;
    }

    /**
     * @param int|null $importFileId
     * @return string|array|null
     */
    public function getImportFileIdsPath(?int $importFileId = null): mixed
    {
        if ($importFileId) {
            return $this->importFileIdsPath[$importFileId] ?? null;
        }

        return $this->importFileIdsPath;
    }
}
