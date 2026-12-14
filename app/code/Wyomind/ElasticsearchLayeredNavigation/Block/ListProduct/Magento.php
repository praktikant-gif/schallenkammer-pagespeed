<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Block\ListProduct;

use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Block\Product\Context;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Api\FilterFactory;
use Magento\Framework\Api\Search\FilterGroupFactory;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Helper\PostHelper;
use Magento\Framework\Url\Helper\Data;
use Wyomind\ElasticsearchCore\Helper\Data as ELSCoreHelperData;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Config;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Frontend;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Toolbar;
use Wyomind\Framework\Helper\Module;
class Magento extends \Magento\Catalog\Block\Product\ListProduct
{
    /**
     * @var CollectionFactory
     */
    protected $productCollectionFactory;
    /**
     * @var ObjectManager
     */
    protected $objectManager;
    /**
     * @var FilterGroupFactory
     */
    protected $filterGroupFactory;
    /**
     * @var FilterFactory
     */
    protected $filterFactory;
    /**
     * @var ElslnToolbar
     */
    protected $elslnToolbarHelper;
    private $results = null;
    private $type = "";
    private $isAdvancedSearch = false;
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind, Context $context, PostHelper $postDataHelper, Resolver $layerResolver, CategoryRepositoryInterface $categoryRepository, Data $urlHelper, CollectionFactory $productCollectionFactory, FilterGroupFactory $filterGroupFactory, FilterFactory $filterFactory, array $data = [])
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $postDataHelper, $layerResolver, $categoryRepository, $urlHelper, $data);
        $this->productCollectionFactory = $productCollectionFactory;
        $this->type = $this->getData('type');
        $this->filterGroupFactory = $filterGroupFactory;
        $this->filterFactory = $filterFactory;
        $this->isAdvancedSearch = $this->request->getModuleName() == "catalogsearch" && $this->request->getActionName() == "result";
    }
    protected function _getProductCollection()
    {
        if ($this->isAdvancedSearch || !$this->isAllowed()) {
            return parent::_getProductCollection();
        }
        if ($this->_productCollection === null) {
            $this->_productCollection = $this->initializeProductCollectionLocal();
        }
        return $this->_productCollection;
    }
    /**
     * @return \Magento\Catalog\Model\ResourceModel\Product\Collection|mixed
     * @throws \Magento\Framework\Exception\LocalizedException
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    private function initializeProductCollectionLocal()
    {
        $this->results = $this->frontendHelper->getResult($this->type);
        $products = $this->results['products'];
        $params = $this->getRequest()->getParams();
        if (isset($this->results['options'])) {
            foreach ($this->results['options'] as $key => $values) {
                if (!is_numeric($key)) {
                    if (is_array($values)) {
                        $this->getRequest()->getQuery()->set($key, implode(',', $values));
                    } else {
                        $this->getRequest()->getQuery()->set($key, $values);
                    }
                }
            }
        }
        $ids = [];
        $images = [];
        $names = [];
        // to keep highlights if needed
        $i = 0;
        foreach ($products as $product) {
            $ids[$i] = $product['id'];
            $names[$i] = $product['name'];
            $images[$i] = $product['image'];
            //
            //            if (isset($product['configurable_index']) && !empty($this->results['options'])) {
            //                $confIndex = json_decode($product['configurable_index'],true);
            //                foreach ($confIndex as $productId => $options) {
            //
            //                }
            //            }
            $i++;
        }
        /** @var \Magento\Catalog\Model\ResourceModel\Product\Collection $collection */
        $collection = $this->productCollectionFactory->create();
        if (!empty($ids)) {
            $collection->addFieldToFilter('entity_id', ['in' => $ids]);
            $collection->addAttributeToSelect('*');
            $collection->getSelect()->order(new \Zend_Db_Expr("FIELD(e.entity_id, " . implode(',', $ids) . ")"));
            $collection->addMediaGalleryData();
        } else {
            $collection->addFieldToFilter('entity_id', ['eq' => -1]);
        }
        $i = 0;
        foreach ($collection as &$item) {
            if (isset($images[$i]) && $images[$i] != "") {
                $image = preg_replace("#.*[/\\\\]media[/\\\\]catalog[/\\\\]product[/\\\\]cache[/\\\\][a-z0-9]+[/\\\\](.*)#", "/\\1", $images[$i]);
                $item->setData('image', $image);
                $item->setData('small_image', $image);
                //
                $item->setData('thumbnail', $image);
            }
            if (isset($names[$i])) {
                $item->setData('name', $names[$i]);
            }
            $i++;
        }
        return $collection;
    }
    public function getMode()
    {
        return $this->toolbarHelper->getCurrentMode();
    }
    public function toHtml()
    {
        if ($this->isAdvancedSearch || !$this->isAllowed()) {
            return parent::toHtml();
        }
        $list = parent::toHtml();
        if ($this->getData('mode') == "ajax") {
            $html = $list;
            $html = substr($html, strpos($html, "<li"));
            $html = substr($html, 0, strrpos($html, "</li>") + 5);
            if (preg_match("| data-src=|", $html)) {
                $html = preg_replace("| src=.*|", "", $html);
                $html = preg_replace("| data-src=|", "src=", $html);
            }
            return $html;
        }
        $storeId = $this->dataHelper->getCurrentStoreId();
        $currentPerPage = $this->toolbarHelper->getCurrentPerPage();
        $isInfiniteScrollEnabled = $this->configHelper->isInfiniteScrollEnabled($this->type, $storeId);
        $isInfiniteScrollAutomatic = $this->configHelper->isInfiniteScrollAutomatic($this->type, $storeId);
        $infiniteScrollStep = $this->configHelper->getInfiniteScrollStep($this->type, $storeId);
        $labels = $this->configHelper->getLabels($storeId);
        $size = $isInfiniteScrollEnabled ? $infiniteScrollStep : $currentPerPage;
        $switcher = $this->getChildBlock("wyo.eln.listing.products.mode.switcher.magento")->setData('type', $this->type);
        $amountData = $this->results['amount'];
        $amount = $this->getChildBlock("wyo.eln.listing.products.amount.magento")->setData('count', $amountData['total'])->setData('from', ($amountData['current'] - 1) * $size + 1)->setData('to', min($amountData['total'], ($amountData['current'] - 1) * $size + 1 + $size))->setData('labels', $labels)->setData('infiniteScroll', $isInfiniteScrollEnabled)->setData('type', $this->type);
        $sorter = $this->getChildBlock("wyo.eln.listing.products.sorter.magento")->setData('type', $this->type);
        $paging = null;
        $infiniteScroll = null;
        if (!$isInfiniteScrollEnabled) {
            $paging = $this->getChildBlock("wyo.eln.listing.products.paging.magento")->setData('previous', $amountData['previous'])->setData('next', $amountData['next'])->setData('current', $amountData['current'])->setData('size', $size)->setData('pages', $amountData['pages'])->setData('type', $this->type);
        } else {
            $infiniteScroll = $this->getChildBlock("wyo.eln.listing.products.infinite.scroll.magento")->setData('labels', $labels)->setData('isInfiniteScrollAutomatic', $isInfiniteScrollAutomatic)->setData('next', $amountData['next']);
        }
        $limiter = $this->getChildBlock("wyo.eln.listing.products.limiter.magento")->setData('type', $this->type);
        $js = $this->getChildBlock("wyo.eln.listing.products.js")->setData('type', $this->type);
        return '<div class="eln-toolbar toolbar toolbar-products">' . $switcher->toHtml() . $amount->toHtml() . $sorter->toHtml() . '</div>' . '<span id="eln-product-products">' . $list . '</span>' . '<div class="eln-toolbar toolbar">' . (!$isInfiniteScrollEnabled ? $paging->toHtml() . $limiter->toHtml() : $infiniteScroll->toHtml()) . '</div>' . $js->toHtml();
    }
    public function isAllowed()
    {
        if ($this->getData('ifconfig')) {
            return $this->moduleHelper->getStoreConfig($this->getData('ifconfig'), $this->_storeManager->getStore()->getId());
        }
        return true;
    }
}
