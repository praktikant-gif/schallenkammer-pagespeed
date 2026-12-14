<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Setup\Patch\Schema;

use Amasty\ProductAttachment\Model\File\ResourceModel\File;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;

class FileDropTriggers implements SchemaPatchInterface
{
    public const TABLES_WITH_TRIGGERS = [
        File::FILE_STORE_TABLE_NAME,
        File::FILE_STORE_CATEGORY_TABLE_NAME,
        File::FILE_STORE_PRODUCT_TABLE_NAME,
        File::FILE_STORE_CATEGORY_PRODUCT_TABLE_NAME
    ];

    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        foreach (self::TABLES_WITH_TRIGGERS as $table) {
            $connection->dropTrigger('updated_time_for_' . $table);
        }

        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}
