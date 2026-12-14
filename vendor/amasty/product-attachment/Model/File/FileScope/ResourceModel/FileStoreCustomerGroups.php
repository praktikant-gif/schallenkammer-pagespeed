<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\File\FileScope\ResourceModel;

use Amasty\ProductAttachment\Api\Data\FileStoreCustomerGroupInterface;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class FileStoreCustomerGroups extends AbstractDb
{
    public const TABLE_NAME = 'amasty_file_store_customer_group';

    protected function _construct()
    {
        $this->_init(
            self::TABLE_NAME,
            FileStoreCustomerGroupInterface::CUSTOMER_GROUP_ID
        );
    }

    public function saveCustomerGroupIds(int $fileStoreId, array $groupIds): void
    {
        $groupsTableName = $this->getMainTable();
        $this->getConnection()->delete(
            $groupsTableName,
            [FileStoreCustomerGroupInterface::FILE_STORE_ID . ' = ?' => $fileStoreId]
        );

        $insertData = [];
        foreach ($groupIds as $id) {
            $insertData[] = [
                FileStoreCustomerGroupInterface::FILE_STORE_ID => $fileStoreId,
                FileStoreCustomerGroupInterface::CUSTOMER_GROUP_ID => $id !=='' ? $id : null
            ];
        }
        $this->getConnection()->insertMultiple($groupsTableName, $insertData);
    }

    public function getCustomerGroupIds(int $fileStoreId): ?array
    {
        $select = $this->getConnection()->select()->from(
            $this->getMainTable(),
            [FileStoreCustomerGroupInterface::CUSTOMER_GROUP_ID]
        )->where(
            FileStoreCustomerGroupInterface::FILE_STORE_ID . ' = ?',
            $fileStoreId
        );
        $groupIds = $this->getConnection()->fetchCol($select);

        return $groupIds ?: null;
    }
}
