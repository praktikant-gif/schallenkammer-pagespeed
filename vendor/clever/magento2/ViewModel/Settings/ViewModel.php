<?php

namespace CleverReach\CleverReachIntegration\ViewModel\Settings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\Contracts\OrderService as BaseOrderService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Contracts\SyncSettingsService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Repository\Customers\SubscriberRepository;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders\OrderService;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * Class ViewModel
 *
 * @package CleverReach\CleverReachIntegration\ViewModel\Settings
 */
class ViewModel implements ArgumentInterface
{
    /**
     * @var SubscriberRepository
     */
    private $subscriberRepository;

    public function __construct(SubscriberRepository $subscriberRepository)
    {
        $this->subscriberRepository = $subscriberRepository;
    }

    /**
     * @return string
     */
    public function getSubscribersExists(): string
    {
        return $this->subscriberRepository->count() > 0 ? '1' : '0';
    }

    /**
     * @return bool
     */
    public function shouldEnableOlderData(): bool
    {
        try {
            $allOrdersSynced = $this->getOrderService()->areAllOrdersSynced();
            $buyerEnabled = $this->areBuyerEnabled();

            return !$allOrdersSynced && $buyerEnabled;
        } catch (QueryFilterInvalidParamException $e) {
            Logger::logError($e->getMessage(), 'Integration');
        }

        return false;
    }

    /**
     * @return bool
     */
    private function areBuyerEnabled(): bool
    {
        $buyer = false;
        $enabledServices = $this->getSyncService()->getEnabledServices();

        foreach ($enabledServices as $service) {
            if ($service->getUuid() === 'buyer-service') {
                $buyer = true;
                break;
            }
        }

        return $buyer;
    }

    /**
     * @return SyncSettingsService
     */
    private function getSyncService(): SyncSettingsService
    {
        /** @var SyncSettingsService $syncService */
        $syncService = ServiceRegister::getService(SyncSettingsService::CLASS_NAME);

        return $syncService;
    }

    /**
     * Retrieves order service.
     *
     * @return OrderService
     */
    protected function getOrderService(): OrderService
    {
        /** @var OrderService $orderService */
        $orderService = ServiceRegister::getService(BaseOrderService::CLASS_NAME);

        return $orderService;
    }
}
