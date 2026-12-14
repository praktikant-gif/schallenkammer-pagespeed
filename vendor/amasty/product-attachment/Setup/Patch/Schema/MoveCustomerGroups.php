<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Setup\Patch\Schema;

use Amasty\ProductAttachment\Api\Data\FileScopeInterface;
use Amasty\ProductAttachment\Api\Data\FileStoreCustomerGroupInterface;
use Amasty\ProductAttachment\Model\File\FileScope\ResourceModel\FileStoreCustomerGroups;
use Amasty\ProductAttachment\Model\File\ResourceModel\File;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class MoveCustomerGroups implements DataPatchInterface
{
    public const ALL_CUSTOMER_GROUPS = '';

    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
    }

    public function apply(): self
    {
        $this->insertCustomerGroups();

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

    private function insertCustomerGroups(): void
    {
        $connection = $this->moduleDataSetup->getConnection();

        $data = $this->retrieveData();
        $tableName = $this->moduleDataSetup->getTable(FileStoreCustomerGroups::TABLE_NAME);
        if (!empty($data) && $this->moduleDataSetup->tableExists($tableName)) {
            $connection->insertMultiple($tableName, $this->prepareDataToInsert($data));
            //life happens
            $connection->dropColumn(
                $this->moduleDataSetup->getTable(File::FILE_STORE_TABLE_NAME),
                FileScopeInterface::CUSTOMER_GROUPS
            );
        }
    }

    private function retrieveData(): array
    {
        $connection = $this->moduleDataSetup->getConnection();

        $storeFileTable = $this->moduleDataSetup->getTable(File::FILE_STORE_TABLE_NAME);
        if ($connection->tableColumnExists($storeFileTable, FileScopeInterface::CUSTOMER_GROUPS)) {
            $select = $connection->select()->from(
                $storeFileTable,
                [FileScopeInterface::FILE_STORE_ID, FileScopeInterface::CUSTOMER_GROUPS]
            )->where(FileScopeInterface::CUSTOMER_GROUPS . ' IS NOT NULL');

            return $connection->fetchPairs($select);
        }

        return [];
    }

    private function prepareDataToInsert(array $data): array
    {
        $dataToInsert = [];
        $existingGroups = $this->getExistingGroups();
        $existingGroups[] = self::ALL_CUSTOMER_GROUPS;
        foreach ($data as $storeFileId => $customerGroups) {
            foreach (explode(',', $customerGroups) as $groupId) {
                if (in_array($groupId, $existingGroups)) {
                    $dataToInsert[] = [
                        FileStoreCustomerGroupInterface::FILE_STORE_ID => $storeFileId,
                        FileStoreCustomerGroupInterface::CUSTOMER_GROUP_ID =>
                            $groupId === self::ALL_CUSTOMER_GROUPS ? null : $groupId
                    ];
                }
            }
        }

        return $dataToInsert;
    }

    private function getExistingGroups(): array
    {
        $connection = $this->moduleDataSetup->getConnection();
        $customerGroupTable = $this->moduleDataSetup->getTable('customer_group');
        $select = $connection->select()->from($customerGroupTable, ['customer_group_id']);

        return $connection->fetchCol($select);
    }
}
