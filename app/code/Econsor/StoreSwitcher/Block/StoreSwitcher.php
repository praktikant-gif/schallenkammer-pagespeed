<?php
declare(strict_types=1);

namespace Econsor\StoreSwitcher\Block;

use Magento\Framework\View\Element\Template;
use Magento\Framework\Registry;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Framework\App\Request\Http;
use Magento\UrlRewrite\Model\UrlFinderInterface as UrlRewriteFinder;
use Magento\Catalog\Model\Product;
use Psr\Log\LoggerInterface;

class StoreSwitcher extends Template
{
    protected $storeManager;
    protected $logger;
    protected Registry $registry;
    protected Http $request;
    protected UrlRewriteFinder $urlRewriteFinder;

    public function __construct(
        Template\Context $context,
        StoreManagerInterface $storeManager,
        Registry $registry,
        Http $request,
        UrlRewriteFinder $urlRewriteFinder,
        LoggerInterface $logger,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->registry = $registry;
        $this->request = $request;
        $this->storeManager = $storeManager;
        $this->urlRewriteFinder = $urlRewriteFinder;
        $this->logger = $logger;
    }

    public function getStores()
    {
        try {
            $stores = $this->storeManager->getStores(true, true);
            $this->logger->info('Stores retrieved successfully.', ['count' => count($stores)]);
            return $stores;
        } catch (\Exception $e) {
            $this->logger->error('Error retrieving stores: ' . $e->getMessage());
            return [];
        }
    }

    public function getUrlByStore( StoreInterface $store): string
    {
        return $this->getUrlByCurrentPageType($store);
    }

    private function getUrlByCurrentPageType(StoreInterface $store)
    {
        $fullActionName = $this->request->getFullActionName();
        file_put_contents(BP.'/var/log/storeswitch.log', 'full action name:'.$fullActionName.PHP_EOL, 8);
        $currentUrl = $store->getCurrentUrl(true);
        switch ($fullActionName) {
            case 'catalog_product_view':
                $productPageRequestPath =  $this->getUrlForProductPage($store->getId());
                return $this->replaceRequestPathIn($currentUrl, $productPageRequestPath ?? "", $store->getBaseUrl());
            // case 'cms_index_index':
            // case 'cms_page_view':
            //     return $this->;
            //
            // case 'catalog_product_view':
            //     return 'Product Page';
            //
            // case 'catalog_category_view':
            //     return 'Category Page';
            //
            // case 'checkout_cart_index':
            //     return 'Shopping Cart';
            //
            // case 'checkout_index_index':
            //     return 'Checkout Page';
            //
            // case 'customer_account_login':
            //     return 'Login Page';
            //
            // case 'customer_account_create':
            //     return 'Registration Page';

            default:
                return $currentUrl;
        }

    }

    /**
     * @param int|string $storeId
     * @return string|null
     */
    private function getUrlForProductPage($storeId): ?string
    {
        file_put_contents(BP.'/var/log/storeswitch.log', 'storeId:'.$storeId.PHP_EOL, 8);
        /** @var Product $product */
        $product = $this->registry->registry('current_product');
        if (!$product) {
            return null;
        }

        $filterData = [
            'entity_type' => 'product',
            'entity_id' => $product->getId(),
            'store_id' => $storeId
        ];

        $urlRewrites = $this->urlRewriteFinder->findOneByData($filterData);
        if (!$urlRewrites) {
            return null;
        }

        return $urlRewrites->getRequestPath();
    }

    private function replaceRequestPathIn(string $requestUrl, string $replacementPath, string $baseUrl)
    {
        $urlParts = parse_url($requestUrl);
        file_put_contents(BP.'/var/log/storeswitch.log', 'request ULR'.print_r($urlParts, true).PHP_EOL, 8);
        return $baseUrl . $replacementPath . '?' . $urlParts['query'];
    }
}

?>
