<?php
/**
 * Mirasvit
 *
 * This source file is subject to the Mirasvit Software License, which is available at https://mirasvit.com/license/.
 * Do not edit or add to this file if you wish to upgrade the to newer versions in the future.
 * If you wish to customize this module for your needs.
 * Please refer to http://www.magentocommerce.com for more information.
 *
 * @category  Mirasvit
 * @package   mirasvit/module-optimize
 * @version   2.1.21
 * @copyright Copyright (C) 2025 Mirasvit (https://mirasvit.com/)
 */


declare(strict_types=1);

namespace Mirasvit\OptimizeImage\Service;

use Mirasvit\OptimizeImage\Api\Data\FileInterface;
use Mirasvit\OptimizeImage\Model\ConfigProvider;
use Mirasvit\OptimizeImage\Model\ResourceModel\File\Collection;
use Mirasvit\OptimizeImage\Repository\FileRepository;

class FileListBatchService
{
    private $configProvider;

    private $fileRepository;

    public function __construct(
        ConfigProvider $configProvider,
        FileRepository $fileRepository
    ) {
        $this->configProvider = $configProvider;
        $this->fileRepository = $fileRepository;
    }

    public function getSize(): int
    {
        return (int)$this->getUnprocessedCollection()->getSize();
    }

    public function getBatch(int $batchSize = 100, ?string $path = null): ?Collection
    {
        if ($path) {
            $collection = $this->getUnprocessedCollectionByPath($path, $batchSize);
        } else {
            $collection = $this->getUnprocessedCollection($batchSize);
        }

        if ($collection->count() === 0) {
            return null;
        }

        return $collection;
    }

    public function getUnprocessedCollection(?int $limit = null): Collection
    {
        if (!$limit) {
            return $this->getFullUnprocessedCollection();
        }

        $notOptimizedFilterField = $this->configProvider->isWebpEnabled()
            ? FileInterface::WEBP_HASH
            : FileInterface::ACTUAL_SIZE;

        $collection = $this->fileRepository->getCollection()
            ->addFieldToFilter($notOptimizedFilterField, ['null' => true])
            ->setPageSize($limit);

        if ($collection->getSize()) {
            return $collection;
        }

        $collection = $this->fileRepository->getCollection()
            ->addFieldToFilter(FileInterface::COMPRESSION, ['neq' => $this->configProvider->getCompressionLevel()])
            ->setPageSize($limit);

        if ($collection->getSize()) {
            return $collection;
        }

        $collection = $this->fileRepository->getCollection()
            ->addFieldToFilter(FileInterface::PROCESSED_AT, ['lteq' => date('Y-m-d H:i:s', time() - 365 * 24 * 60 * 60)])
            ->setPageSize($limit);

        return $collection;
    }

    private function getFullUnprocessedCollection(): Collection
    {
        $collection = $this->fileRepository->getCollection();

        $notOptimizedFilterField = $this->configProvider->isWebpEnabled()
            ? FileInterface::WEBP_HASH
            : FileInterface::ACTUAL_SIZE;

        $collection->addFieldToFilter([
            $notOptimizedFilterField, FileInterface::PROCESSED_AT, FileInterface::COMPRESSION,
        ], [
            ['null' => true],
            ['lteq' => date('Y-m-d H:i:s', time() - 365 * 24 * 60 * 60)],
            ['neq' => $this->configProvider->getCompressionLevel()],
        ])->setOrder(FileInterface::ID);

        return $collection;
    }

    public function getUnprocessedCollectionByPath(string $path, ?int $limit = null): Collection
    {
        $notOptimizedFilterField = $this->configProvider->isWebpEnabled()
            ? FileInterface::WEBP_HASH
            : FileInterface::ACTUAL_SIZE;

        $collection = $this->fileRepository->getCollection()
            ->addFieldToFilter($notOptimizedFilterField, ['null' => true])
            ->addFieldToFilter('relative_path', ['like' => 'pub/media/' . $path . '%']);

        if ($limit) {
            $collection->setPageSize($limit);
        }

        if ($collection->getSize()) {
            return $collection;
        }

        $collection = $this->fileRepository->getCollection()
            ->addFieldToFilter(FileInterface::COMPRESSION, ['neq' => $this->configProvider->getCompressionLevel()])
            ->addFieldToFilter('relative_path', ['like' => 'pub/media/' . $path . '%']);

        if ($limit) {
            $collection->setPageSize($limit);
        }

        if ($collection->getSize()) {
            return $collection;
        }

        $collection = $this->fileRepository->getCollection()
            ->addFieldToFilter(FileInterface::PROCESSED_AT, ['lteq' => date('Y-m-d H:i:s', time() - 365 * 24 * 60 * 60)])
            ->addFieldToFilter('relative_path', ['like' => 'pub/media/' . $path . '%']);

        if ($limit) {
            $collection->setPageSize($limit);
        }

        return $collection;
    }
}
