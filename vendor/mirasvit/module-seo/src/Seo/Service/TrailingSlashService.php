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
 * @package   mirasvit/module-seo
 * @version   2.11.22
 * @copyright Copyright (C) 2026 Mirasvit (https://mirasvit.com/)
 */


declare(strict_types=1);

namespace Mirasvit\Seo\Service;

use Exception;
use Magento\Framework\App\ResourceConnection;
use Magento\UrlRewrite\Model\ResourceModel\UrlRewriteCollectionFactory;
use Magento\UrlRewrite\Model\UrlRewrite;
use Magento\UrlRewrite\Model\UrlRewriteFactory;
use Magento\UrlRewrite\Model\ResourceModel\UrlRewrite as UrlRewriteResource;
use Mirasvit\Seo\Model\Config;
use Psr\Log\LoggerInterface;

class TrailingSlashService
{
    private $urlRewriteCollectionFactory;

    private $urlRewriteFactory;

    private $urlRewriteResource;

    private $resourceConnection;

    private $config;

    private $logger;

    public function __construct(
        UrlRewriteCollectionFactory $urlRewriteCollectionFactory,
        UrlRewriteFactory           $urlRewriteFactory,
        UrlRewriteResource          $urlRewriteResource,
        ResourceConnection          $resourceConnection,
        Config                      $config,
        LoggerInterface             $logger
    ) {
        $this->urlRewriteCollectionFactory = $urlRewriteCollectionFactory;
        $this->urlRewriteFactory           = $urlRewriteFactory;
        $this->urlRewriteResource          = $urlRewriteResource;
        $this->resourceConnection          = $resourceConnection;
        $this->config                      = $config;
        $this->logger                      = $logger;
    }

    public function processUrlRewrites(?int $storeId = null, ?string $entityType = null)
    {
        if (!$this->config->getTrailingSlash($storeId)) {
            return;
        }

        try {
            $collection = $this->urlRewriteCollectionFactory->create();

            $collection->addFieldToFilter('redirect_type', 0);

            if ($storeId) {
                $collection->addFieldToFilter('store_id', $storeId);
            }

            if ($entityType) {
                $collection->addFieldToFilter('entity_type', $entityType);
            }

            $batchSize = 1000;
            $page      = 1;

            $collection->setPageSize($batchSize);

            do {
                $collection->setCurPage($page);
                $collection->clear();

                foreach ($collection as $urlRewrite) {
                    $this->processUrlRewrite($urlRewrite);
                }

                $page++;
            } while ($collection->count() >= $batchSize);

        } catch (Exception $e) {
            $this->logger->error('Error processing URL rewrites: ' . $e->getMessage(), ['exception' => $e]);
            throw $e;
        }
    }

    public function processUrlRewrite(UrlRewrite $urlRewrite): bool
    {
        $requestPath = $urlRewrite->getRequestPath();
        $storeId     = (int)$urlRewrite->getStoreId();

        if ($urlRewrite->getRedirectType() > 0) {
            return false;
        }

        $trailingSlashOption = $this->config->getTrailingSlash($storeId);

        if (!$trailingSlashOption) {
            return false;
        }

        if ($this->hasCorrectFormat($requestPath, $storeId)) {
            return false;
        }

        $newRequestPath = $this->formatUrl($requestPath, $storeId);

        return $this->updateUrlRewrite($urlRewrite, $newRequestPath, $requestPath, $storeId);
    }

    public function formatUrl(string $url, ?int $storeId = null): string
    {
        if (preg_match('/\.[a-zA-Z0-9]{1,5}$/', $url)) {
            return $url;
        }

        $trailingSlashOption = $this->config->getTrailingSlash($storeId);

        if ($trailingSlashOption === Config::TRAILING_SLASH) {
            return rtrim($url, '/') . '/';
        } elseif ($trailingSlashOption === Config::NO_TRAILING_SLASH) {
            if (substr($url, -1) === '/' && strlen($url) > 1) {
                return rtrim($url, '/');
            }
        }

        return $url;
    }

    public function hasCorrectFormat(string $url, ?int $storeId = null): bool
    {
        if (preg_match('/\.[a-zA-Z0-9]{1,5}$/', $url)) {
            return true;
        }

        $trailingSlashOption = $this->config->getTrailingSlash($storeId);

        $hasTrailingSlash = (substr($url, -1) === '/') && (substr($url, -2) !== '//');

        if ($trailingSlashOption === Config::TRAILING_SLASH) {
            return $hasTrailingSlash;
        } elseif ($trailingSlashOption === Config::NO_TRAILING_SLASH) {
            return !$hasTrailingSlash || $url === '/';
        }

        return true;
    }

    /**
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    private function updateUrlRewrite(UrlRewrite $urlRewrite, string $newRequestPath, string $oldRequestPath, int $storeId): bool
    {
        $connection = $this->resourceConnection->getConnection();

        $redirectCreated = false;

        try {
            $connection->beginTransaction();

            if ($this->urlRewriteExists($newRequestPath, $storeId)) {
                $existingUrlRewrite = $this->findRedirectToPath($newRequestPath, $oldRequestPath, $storeId);

                if ($existingUrlRewrite) {
                    try {
                        $conflictingRewrite = $this->findUrlRewrite($oldRequestPath, $storeId);
                        if ($conflictingRewrite) {
                            $this->urlRewriteResource->delete($existingUrlRewrite);
                        } else {
                            $existingUrlRewrite->setRequestPath($oldRequestPath);
                            $existingUrlRewrite->setTargetPath($newRequestPath);
                            $existingUrlRewrite->setDescription('Reversed by TrailingSlashService');
                            $this->urlRewriteResource->save($existingUrlRewrite);

                            $redirectCreated = true;
                        }
                    } catch (Exception $e) {
                        $this->logger->error('Error reversing redirect: ' . $e->getMessage(), ['exception' => $e]);
                        $connection->rollBack();
                        return false;
                    }
                } else {
                    $connection->rollBack();
                    return false;
                }
            }

            if (!$redirectCreated) {
                try {
                    if (!$this->urlRewriteExists($oldRequestPath, $storeId)) {
                        $redirectUrlRewrite = $this->urlRewriteFactory->create();
                        $redirectUrlRewrite->setEntityType($urlRewrite->getEntityType())
                            ->setEntityId($urlRewrite->getEntityId())
                            ->setRequestPath($oldRequestPath)
                            ->setTargetPath($newRequestPath)
                            ->setRedirectType(301)
                            ->setStoreId($storeId)
                            ->setDescription('Auto-generated by TrailingSlashService');

                        $this->urlRewriteResource->save($redirectUrlRewrite);
                    } else {
                        $this->logger->info(
                            sprintf(
                                'Could not create redirect from %s to %s - conflict with existing URL rewrite',
                                $oldRequestPath,
                                $newRequestPath
                            )
                        );
                    }
                } catch (Exception $e) {
                    $this->logger->error('Error creating redirect: ' . $e->getMessage(), ['exception' => $e]);
                }
            }

            if ($this->urlRewriteExists($newRequestPath, $storeId)) {
                $existingUrlRewrite = $this->findUrlRewrite($newRequestPath, $storeId);
                if ($existingUrlRewrite
                    && $existingUrlRewrite->getId() != $urlRewrite->getId()
                    && $existingUrlRewrite->getRedirectType() == 0
                ) {
                    $this->logger->error(
                        sprintf(
                            'Cannot update URL rewrite ID %s from %s to %s - conflict with existing URL rewrite ID %s',
                            $urlRewrite->getId(),
                            $oldRequestPath,
                            $newRequestPath,
                            $existingUrlRewrite->getId()
                        )
                    );
                    $connection->rollBack();
                    return false;
                }
            }

            try {
                $urlRewrite->setRequestPath($newRequestPath);
                $this->urlRewriteResource->save($urlRewrite);
                $connection->commit();
                return true;
            } catch (Exception $e) {
                $this->logger->error('Error updating URL rewrite: ' . $e->getMessage(), ['exception' => $e]);
                $connection->rollBack();
                return false;
            }
        } catch (Exception $e) {
            $this->logger->error('Error in transaction: ' . $e->getMessage(), ['exception' => $e]);
            $connection->rollBack();
            return false;
        }
    }

    private function urlRewriteExists(string $requestPath, int $storeId): bool
    {
        $collection = $this->urlRewriteCollectionFactory->create();
        $collection->addFieldToFilter('request_path', $requestPath);
        $collection->addFieldToFilter('store_id', $storeId);

        return $collection->getSize() > 0;
    }

    private function findRedirectToPath(string $requestPath, string $targetPath, int $storeId): ?UrlRewrite
    {
        $collection = $this->urlRewriteCollectionFactory->create();
        $collection->addFieldToFilter('request_path', $requestPath);
        $collection->addFieldToFilter('target_path', $targetPath);
        $collection->addFieldToFilter('store_id', $storeId);
        $collection->addFieldToFilter('redirect_type', ['gt' => 0]);

        if ($collection->getSize() > 0) {
            return $collection->getFirstItem();
        }

        return null;
    }

    private function findUrlRewrite(string $requestPath, int $storeId): ?UrlRewrite
    {
        $collection = $this->urlRewriteCollectionFactory->create();
        $collection->addFieldToFilter('request_path', $requestPath);
        $collection->addFieldToFilter('store_id', $storeId);

        if ($collection->getSize() > 0) {
            return $collection->getFirstItem();
        }

        return null;
    }

    /**
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function processRequestPath(string $requestPath, int $storeId): bool
    {
        $trailingSlashSetting = $this->config->getTrailingSlash($storeId);

        if (!$trailingSlashSetting || empty($requestPath)) {
            return true;
        }

        if ($requestPath === '/' || empty($requestPath)) {
            return true;
        }

        $urlParts = explode('?', $requestPath);
        $path = $urlParts[0];
        $query = isset($urlParts[1]) ? '?' . $urlParts[1] : '';

        if (strpos($path, '.') !== false ||
            strpos($path, 'api/') === 0 ||
            strpos($path, 'admin/') === 0) {
            return true;
        }

        $hasTrailingSlash = substr($path, -1) === '/';

        try {
            $rewrite = $this->findUrlRewrite($path, $storeId);

            if (!$rewrite) {
                $alternatePath = $hasTrailingSlash ? substr($path, 0, -1) : $path . '/';
                $rewrite = $this->findUrlRewrite($alternatePath, $storeId);

                if ($rewrite) {
                    $this->processUrlRewrite($rewrite);
                    return true;
                }
            } else {
                if (($trailingSlashSetting === Config::TRAILING_SLASH && !$hasTrailingSlash) ||
                    ($trailingSlashSetting === Config::NO_TRAILING_SLASH && $hasTrailingSlash)) {
                    $this->processUrlRewrite($rewrite);
                }
                return true;
            }
        } catch (Exception $e) {
            $this->logger->error('Error processing URL rewrite on-the-fly: ' . $e->getMessage(), [
                'request_path' => $requestPath,
                'store_id' => $storeId,
                'exception' => $e
            ]);
        }

        return false;
    }
}
