<?php

namespace CleverReach\CleverReachIntegration\Handlers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Request\DynamicContentRequest;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Request\SearchTerms;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\Filter\DropdownOption;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\Filter\Filter;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\Filter\FilterCollection;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\SearchResult\SearchResult;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DynamicContentHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\Exceptions\HttpAuthenticationException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ProductSearch\ProductSearchService;
use Exception;
use InvalidArgumentException;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Data\Collection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\ResourceModel\Store\CollectionFactory as StoreFactory;
use Magento\Store\Model\Store;
use Magento\Store\Model\Group;
use Magento\Store\Model\Website;

/**
 * Class ProductSearchHandler
 *
 * @package CleverReach\CleverReachIntegration\Handlers
 */
class ProductSearchHandler extends DynamicContentHandler
{
    public const CLASS_NAME = __CLASS__;

    private const PRODUCT_KEY = 'sku';
    private const STORE_KEY = 'store_id';

    /**
     * @var StoreFactory
     */
    private $storeFactory;

    /**
     * @var ProductSearchService
     */
    private $productSearchService;

    /**
     * ProductSearchHandler constructor.
     *
     * @param StoreFactory $storeFactory
     */
    public function __construct(StoreFactory $storeFactory)
    {
        $this->storeFactory = $storeFactory;
    }

    /**
     * Returns Filter collection for integration
     *
     * @return FilterCollection
     * @throws NoSuchEntityException
     */
    protected function getFilters(): FilterCollection
    {
        $filters = new FilterCollection();

        $filterName = __('Title or SKU');
        $filters->addFilter($this->createFilter($filterName, self::PRODUCT_KEY, Filter::INPUT));
        $filters->addFilter($this->getStoresFilter());

        return $filters;
    }

    /**
     * Returns stores dropdown filter
     *
     * @return Filter
     *
     * @throws NoSuchEntityException
     */
    private function getStoresFilter(): Filter
    {
        $filterName = __('Store View');
        $filter = $this->createFilter($filterName, self::STORE_KEY, Filter::DROPDOWN);

        $stores = $this->storeFactory->create()->setOrder('website_id', Collection::SORT_ORDER_ASC)->setOrder(
            'group_id'
        )->getItems();

        /** @var Store $store */
        foreach ($stores as $store) {
            /** @var Website $website */
            $website = $store->getWebsite();
            /** @var Group $storeGroup */
            $storeGroup = $store->getGroup();

            $text = $website->getName() . ' > ' . $storeGroup->getName() . ' > ' . $store->getName();
            $value = $store->getId();

            $filter->addDropdownOption(new DropdownOption($text, (string)$value));
        }

        return $filter;
    }

    /**
     * Returns search results based on searchTerms
     *
     * @param SearchTerms $searchTerms
     *
     * @return SearchResult
     */
    protected function getSearchResults(SearchTerms $searchTerms): ?SearchResult
    {
        try {
            $this->validateInputParameters($searchTerms);

            $storeId = $searchTerms->getValue(self::STORE_KEY);
            $skuOrTitle = $searchTerms->getValue(self::PRODUCT_KEY);

            return $this->getProductSearchService()->searchProducts($storeId, $skuOrTitle);
        } catch (Exception $exception) {
            return null;
        }
    }

    /**
     * Processes dynamic content request from CleverReach.
     *
     * @param RequestInterface $request
     *
     * @return mixed
     *
     * @throws HttpAuthenticationException
     * @throws QueryFilterInvalidParamException
     */
    public function processDynamicContentRequest(RequestInterface $request)
    {
        $params = $request->getParams();
        $dynamicContentRequest = $this->getDynamicContentRequest($params);

        return $this->handle($dynamicContentRequest);
    }

    /**
     * Returns DynamicContentRequest DTO based on request params
     *
     * @param mixed $params
     *
     * @return DynamicContentRequest
     */
    protected function getDynamicContentRequest($params): DynamicContentRequest
    {
        $dynamicContentRequest = new DynamicContentRequest(
            $params['get'],
            $params['password'],
            ''
        );

        if ($dynamicContentRequest->getType() === 'search') {
            $searchTerms = new SearchTerms();
            $searchTerms->add('store_id', $params['store_id']);
            $searchTerms->add('sku', $params['sku']);
            $dynamicContentRequest->setSearchTerms($searchTerms);
        }

        return $dynamicContentRequest;
    }

    /**
     * Validates input parameters
     *
     * @param mixed $searchTerms
     *
     * @throws InvalidArgumentException
     */
    private function validateInputParameters($searchTerms): void
    {
        if ($searchTerms->getValue(self::STORE_KEY) === null ||
            $searchTerms->getValue(self::PRODUCT_KEY) === null) {
            throw new InvalidArgumentException('Search terms are empty');
        }
    }

    /**
     * Returns product search service
     *
     * @return ProductSearchService
     */
    private function getProductSearchService(): ProductSearchService
    {
        if (!$this->productSearchService) {
            /** @var ProductSearchService $productSearchService */
            $productSearchService = ServiceRegister::getService(ProductSearchService::CLASS_NAME);
            $this->productSearchService = $productSearchService;
        }

        return $this->productSearchService;
    }
}
