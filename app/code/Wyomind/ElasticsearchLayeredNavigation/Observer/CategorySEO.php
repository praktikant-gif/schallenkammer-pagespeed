<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Page\Config;
use Magento\Store\Model\StoreManager;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Category;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Config as ELNConfig;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Frontend;
use Wyomind\Framework\Helper\Module;
class CategorySEO implements ObserverInterface
{
	public $urlBuilder;
	public $pageConfig;
	public $frontendHelper;
	public $categoryHelper;
	public $storeManager;
	public $framework;
	public $configHelper;
	
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    /**
     * @param Observer $observer
     * @return CategorySEO
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function execute(Observer $observer)
    {
        if (!$this->framework->getStoreConfig("wyomind_elasticsearchcore/configuration/can_use_elasticsearchlayerednavigation", $this->storeManager->getStore()->getId())) {
            return $this;
        }
        if ('catalog_category_view' != $observer->getEvent()->getFullActionName() && 'catalogsearch_result_index' != $observer->getEvent()->getFullActionName()) {
            return $this;
        } else {
            if ('catalog_category_view' == $observer->getEvent()->getFullActionName()) {
                $type = 'category';
            } else {
                $type = "search";
            }
        }
        $isInfiniteScrollEnabled = $this->configHelper->isInfiniteScrollEnabled($type);
        if ($isInfiniteScrollEnabled) {
            return $this;
        }
        try {
            //        if ($this->categoryHelper->getCurrentCategoryId() > 0) {
            $results = $this->frontendHelper->getResult($type);
        } catch (\Exception $e) {
            return $this;
        }
        if (!isset($results['amount']) || $results['amount'] == 0) {
            $previous = false;
            $next = false;
            $current = 1;
        } else {
            $previous = $results['amount']['previous'];
            $next = $results['amount']['next'];
            $current = $results['amount']['current'];
        }
        $baseUrl = substr(str_replace("index.php/", "", $this->storeManager->getStore()->getBaseUrl()), 0, -1);
        // next
        if ($next) {
            $this->pageConfig->addRemotePageAsset(($type == "search" ? $baseUrl : '') . $this->frontendHelper->createFilterUrl(true, "page", $current + 1), 'link_rel', ['attributes' => ['rel' => 'next']]);
        }
        // prev
        if ($previous) {
            if ($current - 1 == 1 && $type == 'category') {
                $this->pageConfig->addRemotePageAsset(($type == "search" ? $baseUrl : '') . $this->frontendHelper->createFilterUrlMinus(true, "page", $current - 1), 'link_rel', ['attributes' => ['rel' => 'prev']]);
            } else {
                $this->pageConfig->addRemotePageAsset(($type == "search" ? $baseUrl : '') . $this->frontendHelper->createFilterUrl(true, "page", $current - 1), 'link_rel', ['attributes' => ['rel' => 'prev']]);
            }
        }
        //        }
        return $this;
    }
    protected function getPageUrl($params = [])
    {
        $urlParams = [];
        $urlParams['_current'] = false;
        $urlParams['_escape'] = true;
        $urlParams['_use_rewrite'] = true;
        $urlParams['_query'] = $params;
        return $this->urlBuilder->getUrl('*/*/*', $urlParams);
    }
}