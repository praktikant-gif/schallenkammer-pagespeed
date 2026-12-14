<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Import;

use Amasty\ProductAttachment\Model\Import\Field\ImportFieldInterface;

class ImportFieldsPool
{
    /**
     * @var array<string, ImportFieldInterface>
     */
    private array $fields = [];

    public function __construct(
        array $fields = []
    ) {
        $this->initFields($fields);
    }

    /**
     * @return array<ImportFieldInterface>
     */
    public function getAll(): array
    {
        return $this->fields;
    }

    public function getByCode(string $code): ?ImportFieldInterface
    {
        return $this->fields[$code] ?? null;
    }

    private function initFields(array $fields): void
    {
        foreach ($fields as $field) {
            if (!$field instanceof ImportFieldInterface) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Import Field must be type of "%s". "%s" given.',
                        ImportFieldInterface::class,
                        get_class($field)
                    )
                );
            }
            $this->fields[$field->getCode()] = $field;
        }
    }
}
