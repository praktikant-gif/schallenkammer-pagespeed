<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Helper\ConvertVersion;


use MageMe\WebForms\Api\Data\StoreInterface;
use MageMe\WebForms\Api\StoreRepositoryInterface;
use MageMe\WebForms\Model\ResourceModel\Store;
use MageMe\WebForms\Model\StoreFactory;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Setup\ModuleDataSetupInterface;

class StoreConverter
{
    /**#@+
     * V2 constants
     */
    const ID = 'id';
    const STORE_ID = 'store_id';
    const ENTITY_TYPE = 'entity_type';
    const ENTITY_ID = 'entity_id';
    const STORE_DATA = 'store_data';
    /**#@-*/

    const TABLE_STORE = 'webforms_store';

    /**
     * @var StoreFactory
     */
    private $storeFactory;

    /**
     * @var StoreRepositoryInterface
     */
    private $storeRepository;

    /**
     * StoreConverter constructor.
     * @param StoreRepositoryInterface $storeRepository
     * @param StoreFactory $storeFactory
     */
    public function __construct(
        StoreRepositoryInterface $storeRepository,
        StoreFactory             $storeFactory
    )
    {
        $this->storeFactory    = $storeFactory;
        $this->storeRepository = $storeRepository;
    }

    /**
     * @param ModuleDataSetupInterface $setup
     * @throws CouldNotSaveException
     */
    public function convert(ModuleDataSetupInterface $setup)
    {
        $connection = $setup->getConnection();
        $select     = $connection->select()->from($setup->getTable(self::TABLE_STORE));
        $query      = $select->query()->fetchAll();
        foreach ($query as $oldData) {
            $connection->insertOnDuplicate($setup->getTable(Store::DB_TABLE), [
                StoreInterface::ID        => $oldData[self::ID],
                StoreInterface::STORE_ID  => $oldData[self::STORE_ID],
                StoreInterface::ENTITY_ID => $oldData[self::ENTITY_ID]
            ]);
            $store = $this->storeFactory->create();
            $store->setData($this->convertV2Data($oldData));
            $this->storeRepository->save($store);
        }
    }

    /**
     * @param array $oldData
     * @return array
     */
    public function convertV2Data(array $oldData): array
    {
        $storeData = null;

        if (isset($oldData[self::STORE_DATA]) && !empty($oldData[self::STORE_DATA])) {
            $unserialized = @unserialize($oldData[self::STORE_DATA]);

            if ($unserialized !== false || $oldData[self::STORE_DATA] === 'b:0;') {
                $storeData = $unserialized;
            }
        }

        // Modify data structure based on entity type
        if (is_array($storeData)) {
            $entityType = $oldData[self::ENTITY_TYPE] ?? null;

            if ($entityType === 'field') {
                $storeData = $this->flattenOptionsFromValue($storeData);
            } elseif ($entityType === 'logic') {
                $storeData = $this->flattenLogicData($storeData);
            }
        }

        return [
            StoreInterface::ID                    => $oldData[self::ID] ?? null,
            StoreInterface::STORE_ID              => $oldData[self::STORE_ID] ?? null,
            StoreInterface::ENTITY_ID             => $oldData[self::ENTITY_ID] ?? null,
            StoreInterface::ENTITY_TYPE           => $oldData[self::ENTITY_TYPE] ?? null,
            StoreInterface::STORE_DATA_SERIALIZED => $oldData[self::STORE_DATA] ?? null,

            StoreInterface::STORE_DATA => $storeData ?: []
        ];
    }

    /**
     * Flatten options from the 'value' array to the parent level
     *
     * @param array $data
     * @return array
     */
    private function flattenOptionsFromValue(array $data): array
    {
        if (!isset($data['value']) || !is_array($data['value'])) {
            return $data;
        }

        $valueArray = $data['value'];
        $result     = $data;

        foreach ($valueArray as $key => $value) {
            if (strpos($key, 'options') !== false) {
                if (strpos($key, 'options_') === 0) {
                    $optionKey = 'options';
                } else {
                    $optionKey = $key;
                }

                if (is_string($value)) {
                    $result[$optionKey] = $value;
                } else {
                    $result[$optionKey] = $value;
                }

                unset($result['value'][$key]);
            } else {
                $result[$key] = $value;
                unset($result['value'][$key]);
            }
        }

        if (isset($result['value']) && empty($result['value'])) {
            unset($result['value']);
        }

        return $result;
    }

    /**
     * Flatten logic data structure
     *
     * @param array $data
     * @return array
     */
    private function flattenLogicData(array $data): array
    {
        $result = [];

        if (isset($data['value']) && !empty($data['value'])) {
            $result['value'] = $data['value'];
        }

        if (isset($data['target']) && !empty($data['target'])) {
            $result['target'] = $data['target'];
        }

        if (isset($data['type']) && !empty($data['type'])) {
            $result['type'] = $data['type'];
        }

        if (isset($data['action']) && !empty($data['action'])) {
            $result['action'] = $data['action'];
        }

        if (isset($data['logic_condition']) && !empty($data['logic_condition'])) {
            $result['logic_condition'] = $data['logic_condition'];
        }

        if (isset($data['is_active']) && !empty($data['is_active'])) {
            $result['is_active'] = $data['is_active'];
        }

        if (isset($data['aggregation']) && !empty($data['aggregation'])) {
            $result['aggregation'] = $data['aggregation'];
        }

        return $result ?: $data;
    }
}