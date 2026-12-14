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

namespace MageMe\WebForms\Cron;


use MageMe\WebForms\Api\Data\FileCustomerNotificationInterface;
use MageMe\WebForms\Api\Data\FormInterface;
use MageMe\WebForms\Api\Data\StoreInterface;
use MageMe\WebForms\Api\FileCustomerNotificationRepositoryInterface;
use MageMe\WebForms\Model\ResourceModel\FileCustomerNotification as FileCustomerNotificationResource;
use MageMe\WebForms\Model\ResourceModel\Form;
use MageMe\WebForms\Model\ResourceModel\Form as ResourceForm;
use MageMe\WebForms\Model\ResourceModel\Store;
use Magento\Framework\Exception\CouldNotDeleteException;
use Psr\Log\LoggerInterface;

class CustomerNotificationFilesPurge
{
    /**
     * @var LoggerInterface
     */
    private $logger;
    /**
     * @var FileCustomerNotificationRepositoryInterface
     */
    private $repository;
    /**
     * @var FileCustomerNotificationResource
     */
    private $resource;

    /**
     * CustomerNotificationFilesPurge constructor.
     * @param FileCustomerNotificationResource $resource
     * @param FileCustomerNotificationRepositoryInterface $repository
     * @param LoggerInterface $logger
     */
    public function __construct(
        FileCustomerNotificationResource            $resource,
        FileCustomerNotificationRepositoryInterface $repository,
        LoggerInterface                             $logger
    )
    {
        $this->logger     = $logger;
        $this->repository = $repository;
        $this->resource   = $resource;
    }

    /**
     * Purge customer notification files
     */
    public function execute()
    {
        $files      = $this->repository->getList()->getItems();
        $connection = $this->resource->getConnection();

        /** @var FileCustomerNotificationInterface $file */
        foreach ($files as $file) {
            $select = $connection->select()
                ->from(['mwf' => $this->resource->getTable(ResourceForm::DB_TABLE)], FormInterface::ID)
                ->joinLeft(['mws' => $this->resource->getTable(Store::DB_TABLE)],
                    'mwf.' . FormInterface::ID . ' = mws.' . StoreInterface::ENTITY_ID .
                    ' AND mws.' . StoreInterface::ENTITY_TYPE . ' = \'' . Form::ENTITY_TYPE . '\'',
                    [])
                ->where('mwf.' . FormInterface::CUSTOMER_NOTIFICATION_ATTACHMENTS_SERIALIZED . ' LIKE \'%"id":"' . $file->getId() . '"%\'' .
                    ' OR mws.' . StoreInterface::STORE_DATA_SERIALIZED . ' LIKE \'%"id":"' . $file->getId() . '"%\'');
            $result = $connection->fetchCol($select);
            if (!empty($result)) continue;
            try {
                $this->repository->delete($file);
            } catch (CouldNotDeleteException $e) {
                $this->logger->error($e);
            }
        }
    }
}