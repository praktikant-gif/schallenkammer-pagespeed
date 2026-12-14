<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\ProductSearch\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\SearchResult\SearchResult;

interface ProductSearchService
{
    /**
     * Searches products.
     *
     * @param string $storeId
     * @param string $skuOrTitle
     *
     * @return SearchResult
     */
    public function searchProducts(string $storeId, string $skuOrTitle): SearchResult;
}
