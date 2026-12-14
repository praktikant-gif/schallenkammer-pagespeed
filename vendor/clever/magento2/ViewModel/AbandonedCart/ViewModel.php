<?php

namespace CleverReach\CleverReachIntegration\ViewModel\AbandonedCart;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\CartAutomation;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\StoreAutomationService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Store\StoreService;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class ViewModel
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\AbandonedCart
 */
class ViewModel implements ArgumentInterface
{
    private const DEFAULT_DELAY = 3;

    /**
     * @var mixed[]
     */
    private $stores;

    /**
     * @var string
     */
    private $activeStoreId;

    /**
     * @var CartAutomation
     */
    private $cartAutomation;

    /** @var RequestInterface  */
    protected $request;

    /**
     * ViewModel constructor.
     *
     * @param RequestInterface $request
     * @param StoreAutomationService $storeAutomationService
     * @param StoreService $storeService
     */
    public function __construct(
        RequestInterface $request,
        StoreAutomationService $storeAutomationService,
        StoreService $storeService
    ) {
        $this->request = $request;

        $this->stores = $storeService->getActiveStores();

        $storeId = $this->request->getParam('s') ?: null;
        if ($storeId !== null) {
            $this->activeStoreId = $storeId;
        } else {
            $this->activeStoreId = $this->stores[0]['id'];
        }

        $this->cartAutomation = $storeAutomationService->get($this->activeStoreId);
    }

    /**
     * @return string
     */
    public function getActiveStoreId(): string
    {
        return $this->activeStoreId;
    }

    /**
     * @return mixed[]
     */
    public function getActiveStores(): array
    {
        return $this->stores;
    }

    /**
     * @return string
     */
    public function getStoreName(): string
    {
        if ($this->cartAutomation !== null) {
            return $this->cartAutomation->getName();
        }

        return array_filter($this->stores, function ($el) {
            if ($el['id'] === $this->activeStoreId) {
                return $el;
            }
        })['name'];
    }

    /**
     * @return bool
     */
    public function isAcFunctionsEnabled(): bool
    {
        return $this->cartAutomation !== null && $this->cartAutomation->getStatus() === 'created';
    }

    /**
     * @return bool
     */
    public function isTheaActive(): bool
    {
        // isActive can return null
        return $this->isAcFunctionsEnabled() && !empty($this->cartAutomation->isActive());
    }

    /**
     * @return int
     */
    public function getDelay(): int
    {
        if ($this->isAcFunctionsEnabled() && !empty($this->cartAutomation->getSettings()['delay'])) {
            return (int)$this->cartAutomation->getSettings()['delay'];
        }

        return self::DEFAULT_DELAY;
    }

    /**
     * @return string
     */
    public function getTheaId(): string
    {
        if ($this->cartAutomation === null || $this->cartAutomation->getCondition() === null) {
            return '';
        }

        return $this->cartAutomation->getCondition();
    }
}
