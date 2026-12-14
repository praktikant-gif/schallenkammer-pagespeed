<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\Services\Infrastructure\InitServiceInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Observer for service register
 *
 * Class ServiceRegisterObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class ServiceRegisterObserver implements ObserverInterface
{
    /**
     * @var InitServiceInterface
     */
    public $initService;

    public function __construct(InitServiceInterface $initService)
    {
        $this->initService = $initService;
    }

    /**
     * Register all needed services on highest event
     *
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        $this->initService->init();
    }
}
