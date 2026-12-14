<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import;

use Amasty\Base\Model\Import\Mapping\Mapping as MappingBase;

class Mapping extends MappingBase
{
    /**
     * @var string
     */
    protected $masterAttributeCode = Import::IMPORT_FILE_ID;

    public function __construct(
        private readonly ImportFieldsProcessor $importFieldsProcessor
    ) {
    }

    public function getValidColumnNames(): array
    {
        return $this->importFieldsProcessor->getFieldCodes(true);
    }

    public function processedMapping(): array
    {
        if (!$this->mappings) {
            $this->mappings = $this->importFieldsProcessor->getFieldCodes();
        }

        return parent::processedMapping();
    }
}
