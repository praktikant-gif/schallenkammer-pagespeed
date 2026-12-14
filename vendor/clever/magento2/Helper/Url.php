<?php

namespace CleverReach\CleverReachIntegration\Helper;

use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Url as MagentoUrl;
use Magento\Store\Model\Store;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Class Url
 *
 * @package CleverReach\CleverReachIntegration\Helper
 */
class Url
{
    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var MagentoUrl
     */
    private $urlHelper;

    /**
     * Url constructor.
     *
     * @param StoreManagerInterface $storeManager
     * @param MagentoUrl $urlHelper
     */
    public function __construct(StoreManagerInterface $storeManager, MagentoUrl $urlHelper)
    {
        $this->storeManager = $storeManager;
        $this->urlHelper = $urlHelper;
    }

    /**
     * Extracts FE controllers url from Magento, based on route path and route params.
     *
     * @param string $routePath
     * @param mixed $routeParams
     *
     * @return string
     *
     * @throws NoSuchEntityException
     */
    public function getFrontUrl(string $routePath, $routeParams = null): string
    {
        $storeView = $this->storeManager->getStore();

        $url = $this->urlHelper->setScope($storeView)->getUrl($routePath, $routeParams);

        return $this->removeUnnecessaryQueryParams($url, $routeParams);
    }

    /**
     * Returns base url
     *
     * @return string
     *
     * @throws NoSuchEntityException
     */
    public function getBaseUrl(): string
    {
        /** @var Store $store */
        $store = $this->storeManager->getStore();

        return $store->getBaseUrl();
    }

    /**
     * Removes unnecessary query params
     *
     * @param string $url
     * @param mixed $routeParams
     *
     * @return mixed|string
     */
    private function removeUnnecessaryQueryParams(string $url, $routeParams)
    {
        if ($routeParams !== null) {
            return $url;
        }

        return explode('?', $url)[0];
    }
}
