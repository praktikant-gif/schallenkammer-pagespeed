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



namespace Mirasvit\SeoSitemap\Repository\Provider\Mirasvit;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\DataObject;
use Magento\Framework\ObjectManagerInterface;
use Magento\Sitemap\Helper\Data as DataHelper;
use Magento\Store\Model\ScopeInterface;
use Mirasvit\Seo\Service\Alternate\BlogStrategy;
use Mirasvit\Seo\Service\Config\AlternateConfig;
use Mirasvit\SeoSitemap\Api\Repository\ProviderInterface;

class BlogProvider implements ProviderInterface
{
    private $objectManager;

    private $dataHelper;

    private $blogStrategy;

    private $alternateConfig;

    private $scopeConfig;

    private $request;

    public function __construct(
        ObjectManagerInterface $objectManager,
        DataHelper             $sitemapData,
        BlogStrategy           $blogStrategy,
        AlternateConfig        $alternateConfig,
        ScopeConfigInterface   $scopeConfig,
        RequestInterface       $request
    ) {
        $this->objectManager   = $objectManager;
        $this->dataHelper      = $sitemapData;
        $this->blogStrategy    = $blogStrategy;
        $this->alternateConfig = $alternateConfig;
        $this->scopeConfig     = $scopeConfig;
        $this->request         = $request;
    }

    /**
     * @return string
     */
    public function getModuleName()
    {
        return 'Mirasvit_BlogMx';
    }

    /**
     * @return bool
     */
    public function isApplicable()
    {
        if ($this->request->getFullActionName() == 'seositemap_index_index') {
            return $this->canShow();
        }

        return true;
    }

    /**
     * @return \Magento\Framework\Phrase|string
     */
    public function getTitle()
    {
        return __('Blog');
    }

    /**
     * @param int $storeId
     *
     * @return array
     */
    public function initSitemapItem($storeId)
    {
        $result = [];

        $result[] = new DataObject([
            'changefreq' => $this->dataHelper->getPageChangefreq($storeId),
            'priority'   => $this->dataHelper->getPagePriority($storeId),
            'collection' => $this->getItems($storeId),
        ]);

        return $result;
    }

    /**
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     *
     * @param int $storeId
     *
     * @return array
     */
    public function getItems($storeId)
    {
        $postRepository = $this->objectManager->get('Mirasvit\BlogMx\Repository\PostRepository');

        $collection = $postRepository->getCollection();
        $collection->addStoreFilter($storeId)
            ->addVisibilityFilter();
        $urlBuilder = class_exists('Mirasvit\BlogMx\Model\Url\UrlBuilder') ? $this->objectManager->get('Mirasvit\BlogMx\Model\Url\UrlBuilder') : '';

        $items  = [];
        $catIds = [];

        if ($urlBuilder) {
            $urlBuilder->setStoreId($storeId);
        }

        foreach ($collection as $key => $post) {
            $post = $postRepository->get((int)$post->getId(), (int)$storeId);

            if (!$post) {
                continue;
            }

            $post->setStoreId($storeId);

            $catIds = array_merge($catIds, $post->getCategoryIds());

            $item = new DataObject([
                'id'         => $post->getId(),
                'url'        => $urlBuilder ? $urlBuilder->getPostUrl($post) : $post->getUrl(),
                'title'      => $post->getName(),
                'updated_at' => $post->getUpdatedAt(),
            ]);

            if ($this->alternateConfig->addHreflangToSitemap((int)$storeId)) {
                $item->setAlternates($this->blogStrategy->getBlogAlternates('post', $post));
            }

            $items[] = $item;
        }

        $catIds = array_unique($catIds);

        if (count($catIds)) {
            $catRepository = $this->objectManager->get('Mirasvit\BlogMx\Repository\CategoryRepository');

            $catCollection = $catRepository->getCollection();
            $catCollection->addStoreFilter($storeId)
                ->addVisibilityFilter()
                ->addFieldToFilter('category_id', ['in' => $catIds]); // use only categories with posts

            foreach ($catCollection as $category) {
                $category = $catRepository->get((int)$category->getId(), (int)$storeId);

                if (!$category) {
                    continue;
                }

                $category->setStoreId((int)$storeId);

                $item = new DataObject([
                    'id'         => $category->getId(),
                    'url'        => $urlBuilder ? $urlBuilder->getCategoryUrl($category) : $category->getUrl(),
                    'title'      => $category->getName(),
                    'updated_at' => $category->getUpdatedAt(),
                ]);

                if ($this->alternateConfig->addHreflangToSitemap((int)$storeId)) {
                    $item->setAlternates($this->blogStrategy->getBlogAlternates('category', $category));
                }

                $items[] = $item;
            }
        }

        return $items;
    }

    private function canShow(): bool
    {
        return (bool)$this->scopeConfig->getValue('seositemap/frontend/is_show_blog', ScopeInterface::SCOPE_STORE);
    }
}
