<?php

namespace CleverReach\CleverReachIntegration\Helper;

use Magento\Framework\App\Http\Context as HTTPContext;
use Magento\Store\Api\StoreCookieManagerInterface;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

class StoreResolver
{
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var StoreCookieManagerInterface
     */
    private $storeCookieManager;

    /**
     * @var HTTPContext
     */
    private $httpContext;

    /**
     * StoreResolver constructor.
     *
     * @param StoreManagerInterface $storeManager
     * @param StoreCookieManagerInterface $storeCookieManager
     * @param HTTPContext $httpContext
     */
    public function __construct(
        StoreManagerInterface $storeManager,
        StoreCookieManagerInterface $storeCookieManager,
        HTTPContext $httpContext
    ) {
        $this->storeManager = $storeManager;
        $this->storeCookieManager = $storeCookieManager;
        $this->httpContext = $httpContext;
    }

    /**
     * @param Store $targetStore
     */
    public function setCurrentStore(Store $targetStore): void
    {
        $this->storeManager->setCurrentStore($targetStore->getStoreId());
        $defaultStoreView = $this->storeManager->getDefaultStoreView();

        $this->httpContext->setValue(
            Store::ENTITY,
            $targetStore->getCode(),
            $defaultStoreView ? $defaultStoreView->getCode() : null
        );

        $this->storeCookieManager->setStoreCookie($targetStore);
    }
}
