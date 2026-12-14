<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Controller\Result;

use Magento\Framework\App\Action\Context;
use Magento\Framework\Json\Helper\Data;
use Magento\Store\Model\StoreManagerInterface;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Frontend;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Config;

class Index extends \Magento\Framework\App\Action\Action
{

    /**
     * @var Frontend
     */
    protected $frontendHelper;
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;
    /**
     * @var Data
     */
    protected $jsonHelper;
    /**
     * @var Config
     */
    protected $configHelper;

    /**
     * Index constructor.
     * @param Context $context
     * @param Frontend $frontendHelper
     * @param StoreManagerInterface $storeManager
     * @param Data $jsonHelper
     * @param Config $configHelper
     */
    public function __construct(
        Context $context,
        Frontend $frontendHelper,
        StoreManagerInterface $storeManager,
        Data $jsonHelper,
        Config $configHelper
    ) {
    
        parent::__construct($context);
        $this->frontendHelper = $frontendHelper;
        $this->storeManager = $storeManager;
        $this->jsonHelper = $jsonHelper;


        $this->configHelper = $configHelper;
    }

    /**
     * @return void
     * @throws \Exception
     */
    public function execute()
    {
        $params = $this->getRequest()->getParams();

        $storeCode = isset($params['store']) ? $params['store'] : '';
        $this->storeManager->setCurrentStore($storeCode);

        try {
            $config = new \Wyomind\ElasticsearchCore\Helper\Autocomplete\Config($storeCode);
            $config->getData();
        } catch (\Exception $e) {
            throw $e;
        }
        $configData = $config->getData();

        $client = new \Wyomind\ElasticsearchCore\Model\Client($config);
        $client->init($storeCode);

        $cache = new \Wyomind\ElasticsearchCore\Helper\Cache\FileSystem();
        $synonymsHelper = new \Wyomind\ElasticsearchCore\Helper\Synonyms();

        $searchTerm = "";
        extract($params);
        $searchTerm = strtolower(trim($searchTerm));

        $requester = new \Wyomind\ElasticsearchCore\Helper\Requester($client, $config, $cache, $synonymsHelper);

        if (!isset($customerGroupId)) {
            $customerGroupId = 0;
        }
        if (isset($searchField) && $searchField != "") {
            $requester->setProductSearchField($searchField);
        }

        $displayOutofstockProducts = $configData['display_outofstock_products'];
        $useCategoryUrl = $configData['use_category_url'];
        $requester->setDisplayOutofstockProducts($displayOutofstockProducts);
        $requester->setUseCategoryUrl($useCategoryUrl);

        if (!isset($eaHighlightEnabled)) {
            $eaHighlightEnabled = true;
        } else {
            $eaHighlightEnabled = $eaHighlightEnabled == 'true';
        }

        if (!isset($filters)) {
            $filters = [];
        }
        if (!isset($loadSelectedFilters)) {
            $loadSelectedFilters = true;
        } else {
            $loadSelectedFilters = $loadSelectedFilters == 'true';
        }
        if (!isset($loadBuckets)) {
            $loadBuckets = true;
        } else {
            $loadBuckets = $loadBuckets == 'true';
        }
        if (!isset($highlightEnabled)) {
            $highlightEnabled = true;
        } else {
            $highlightEnabled = $highlightEnabled == 'true';
        }

        if (!isset($layerUpdateSorting)) {
            $layerUpdateSorting = 1;
        }
        if (isset($aggs)) {
            $requester->setBucketsToBuild($aggs);
        }


        if (!isset($categoryId)) {
            $categoryId = -1;
        }

        if (!isset($from)) {
            $from = 0;
        }

        if (!isset($size)) {
            $size = 12;
        }

        if (!isset($order)) {
            $order = "relevance";
        }

        if (!isset($direction)) {
            $direction = "desc";
        }


        $requester->setHtmlMode(true);
        $requester->setDebug($this->configHelper->isDebugEnabled($this->storeManager->getStore()->getId()));

        if (isset($ids)) {
            $result = $requester->getProducts($storeCode, $customerGroupId, $categoryId, $searchTerm, $from, $size, $order, $direction, $filters, $loadSelectedFilters, $loadBuckets, $highlightEnabled, $layerUpdateSorting, false, $ids);
        } else {
            $result = $requester->getProducts($storeCode, $customerGroupId, $categoryId, $searchTerm, $from, $size, $order, $direction, $filters, $loadSelectedFilters, $loadBuckets, $highlightEnabled, $layerUpdateSorting, false);
        }
        $this->frontendHelper->setResult($result);

        if (isset($didyoumean) && $didyoumean === "true") {
            $result['suggest'] = $requester->getSuggestions($storeCode, $searchTerm, 1);
        }

        foreach (array_keys($configData['types']) as $type) {
            if ($configData['types'][$type]['enable'] && isset($$type) && $$type === "true") {
                $limit = $type."Limit";
                if (!isset($$limit)) {
                    $$limit = 5;
                }
                $result[$type] = $requester->searchByType($storeCode, $type, $searchTerm, $$limit, $eaHighlightEnabled);
            }
        }
        $this->_view->loadLayout("catalog_category_view");
        $block = $this->_view->getLayout()->getBlock("category.products.list");
        $block->setData('mode', 'ajax');
        $result['productHtml'] =  $block->toHtml();

        return $this->getResponse()->representJson($this->jsonHelper->jsonEncode($result));
    }
}
