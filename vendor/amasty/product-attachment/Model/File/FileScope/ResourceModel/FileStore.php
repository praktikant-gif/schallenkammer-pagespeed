<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\File\FileScope\ResourceModel;

use Amasty\ProductAttachment\Api\Data\FileInterface;
use Amasty\ProductAttachment\Api\Data\FileScopeInterface;
use Amasty\ProductAttachment\Model\File\ResourceModel\File;
use Magento\Framework\Model\ResourceModel\Db\AbstractDb;
use Magento\Framework\Model\ResourceModel\Db\Context;

class FileStore extends AbstractDb
{
    public function __construct(
        Context $context,
        private readonly FileStoreCustomerGroups $fileStoreCustomerGroupsResource,
        $connectionName = null
    ) {
        parent::__construct($context, $connectionName);
    }

    protected function _construct()
    {
        $this->_init(File::FILE_STORE_TABLE_NAME, FileScopeInterface::FILE_STORE_ID);
    }

    /**
     * @param int $fileId
     * @param int $storeId
     *
     * @return array|bool
     */
    public function getByStoreId($fileId, $storeId)
    {
         $select = $this->getConnection()->select()
            ->from(['fs' => $this->getMainTable()])
            ->where('fs.' . FileScopeInterface::STORE_ID . ' = ?', (int)$storeId)
            ->where('fs.' . FileScopeInterface::FILE_ID . ' = ?', (int)$fileId);

        if ($result = $this->getConnection()->fetchRow($select)) {
            $fileStoreId = (int)$result[FileScopeInterface::FILE_STORE_ID];
            $customerGroups = $this->fileStoreCustomerGroupsResource->getCustomerGroupIds($fileStoreId);
            $result[FileScopeInterface::CUSTOMER_GROUPS] = $customerGroups !== null
                ? implode(',', $customerGroups)
                : null;

            return $result;
        }

         return false;
    }

    public function saveFileStoreData($fileStoreData)
    {
        $customerGroups = $fileStoreData[FileScopeInterface::CUSTOMER_GROUPS] ?? null;
        unset($fileStoreData[FileScopeInterface::CUSTOMER_GROUPS]);

        if (!empty($fileStoreData[FileScopeInterface::FILE_STORE_ID])) {
            $fileStoreId = (int)$fileStoreData[FileScopeInterface::FILE_STORE_ID];
            unset($fileStoreData[FileScopeInterface::FILE_STORE_ID]);
            $this->getConnection()->update(
                $this->getMainTable(),
                $fileStoreData,
                [FileScopeInterface::FILE_STORE_ID . ' = ?' => $fileStoreId]
            );
        } else {
            $this->getConnection()->insert($this->getMainTable(), $fileStoreData);
            $fileStoreId = $this->getConnection()->lastInsertId();
        }
        if (isset($fileStoreData[FileScopeInterface::FILE_ID])) {
            $this->updateMainTable((int)$fileStoreData[FileScopeInterface::FILE_ID]);
        }

        if ($customerGroups !== null) {
            $this->fileStoreCustomerGroupsResource->saveCustomerGroupIds(
                $fileStoreId,
                explode(',', $customerGroups)
            );
        }

        return $fileStoreId;
    }

    /**
     * @param int $fileId
     * @param int $storeId
     *
     * @return \Magento\Framework\DB\Select
     */
    public function getSelectFileStoreByStore($fileId, $storeId)
    {
        return $this->getConnection()->select()
            ->from(['fs' => $this->getMainTable()])
            ->where('fs.' . FileScopeInterface::STORE_ID . ' = ?', (int)$storeId)
            ->where('fs.' . FileScopeInterface::FILE_ID . ' = ?', (int)$fileId)
            ->where(
                '(fs.' . FileScopeInterface::CATEGORY_ID . ' IS NULL OR '
                . 'fs.' . FileScopeInterface::PRODUCT_ID . ' IS NULL)'
            );
    }

    /**
     * @param int $fileId
     * @param int $storeId
     *
     * @return array
     */
    public function getFileStoreByStore($fileId, $storeId)
    {
        $fileStoreData = $this->getConnection()->fetchAll($this->getSelectFileStoreByStore($fileId, $storeId));
        $customerGroups = $this->fileStoreCustomerGroupsResource->getCustomerGroupIds((int)$fileId);
        if ($customerGroups !== null) {
            $fileStoreData[FileScopeInterface::CUSTOMER_GROUPS] = implode(',', $customerGroups);
        }

        return $fileStoreData;
    }

    /**
     * @param array $fileStoreIds
     *
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function deleteMultiple($fileStoreIds)
    {
        if (empty($fileStoreIds)) {
            return;
        }
        foreach ($fileStoreIds as &$fileStoreId) {
            $fileStoreId = (int)$fileStoreId;
        }
        $this->getConnection()->delete(
            $this->getMainTable(),
            [FileScopeInterface::FILE_STORE_ID . ' IN (?)' => array_unique($fileStoreIds)]
        );
    }

    /**
     * @param array $fileStoreData
     *
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function updateFileStoreData($fileStoreData)
    {
        $fileStoreId = (int)$fileStoreData[FileScopeInterface::FILE_STORE_ID];
        if ($fileStoreId) {
            unset($fileStoreData[FileScopeInterface::FILE_STORE_ID]);

            $this->getConnection()->update(
                $this->getMainTable(),
                $fileStoreData,
                [FileScopeInterface::FILE_STORE_ID . ' = ?' => $fileStoreId]
            );
            if (isset($fileStoreData[FileScopeInterface::FILE_ID])) {
                $this->updateMainTable((int)$fileStoreData[FileScopeInterface::FILE_ID]);
            }
        }
    }

    /**
     * @param array $fileStoreData
     *
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function insertFileStoreData($fileStoreData)
    {
        unset($fileStoreData[FileScopeInterface::FILE_STORE_ID]);
        $this->getConnection()->insert($this->getMainTable(), $fileStoreData);
        if (isset($fileStoreData[FileScopeInterface::FILE_ID])) {
            $this->updateMainTable((int)$fileStoreData[FileScopeInterface::FILE_ID]);
        }
    }

    private function updateMainTable(int $fileId): void
    {
        $data = [FileInterface::UPDATED_AT => $this->getConnection()->formatDate(true)];
        $this->getConnection()->update(
            $this->getTable(File::TABLE_NAME),
            $data,
            [FileInterface::FILE_ID . ' = ?' => $fileId]
        );
    }
}
