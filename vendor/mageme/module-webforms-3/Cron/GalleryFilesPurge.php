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


use MageMe\WebForms\Api\Data\FieldInterface;
use MageMe\WebForms\Api\Data\FileGalleryInterface;
use MageMe\WebForms\Api\Data\StoreInterface;
use MageMe\WebForms\Api\FileGalleryRepositoryInterface;
use MageMe\WebForms\Helper\ConfigHelper;
use MageMe\WebForms\Model\ResourceModel\Field;
use MageMe\WebForms\Model\ResourceModel\FileGallery;
use MageMe\WebForms\Model\ResourceModel\Store;
use Magento\Framework\Exception\CouldNotDeleteException;
use Psr\Log\LoggerInterface;

class GalleryFilesPurge
{
    /**
     * @var LoggerInterface
     */
    protected $logger;
    /**
     * @var FileGalleryRepositoryInterface
     */
    protected $repository;
    /**
     * @var FileGallery
     */
    private $resource;
    /**
     * @var ConfigHelper
     */
    private $configHelper;

    /**
     * GalleryFilesPurge constructor.
     * @param FileGallery $fileGalleryResource
     * @param FileGalleryRepositoryInterface $fileGalleryRepository
     * @param ConfigHelper $configHelper
     * @param LoggerInterface $logger
     */
    public function __construct(
        FileGallery                    $fileGalleryResource,
        FileGalleryRepositoryInterface $fileGalleryRepository,
        ConfigHelper                   $configHelper,
        LoggerInterface                $logger
    )
    {
        $this->logger        = $logger;
        $this->repository    = $fileGalleryRepository;
        $this->resource      = $fileGalleryResource;
        $this->configHelper  = $configHelper;
    }

    /**
     * Purge gallery files
     */
    public function execute()
    {
        $purgeEnabled = $this->configHelper->getGalleryFilesPurgeEnable();
        if (!$purgeEnabled) {
            return;
        }
        $files      = $this->repository->getList()->getItems();
        $connection = $this->resource->getConnection();

        /** @var FileGalleryInterface $file */
        foreach ($files as $file) {
            $select = $connection->select()
                ->from(['mwf' => $this->resource->getTable(Field::DB_TABLE)], FieldInterface::ID)
                ->joinLeft(['mws' => $this->resource->getTable(Store::DB_TABLE)],
                    'mwf.' . FieldInterface::ID . ' = mws.' . StoreInterface::ENTITY_ID .
                    ' AND mws.' . StoreInterface::ENTITY_TYPE . ' = \'' . Field::ENTITY_TYPE . '\'',
                    [])
                ->where('mwf.' . FieldInterface::TYPE . ' = (?)', 'gallery')
                ->where('mwf.' . FieldInterface::TYPE_ATTRIBUTES_SERIALIZED . ' LIKE \'%"value_id":"' . $file->getId() . '"%\'' .
                    ' OR mws.' . StoreInterface::STORE_DATA_SERIALIZED . ' LIKE \'%"value_id":"' . $file->getId() . '"%\'');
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