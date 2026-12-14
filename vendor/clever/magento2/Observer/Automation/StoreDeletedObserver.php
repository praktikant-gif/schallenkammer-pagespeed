<?php

namespace CleverReach\CleverReachIntegration\Observer\Automation;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToDeleteAutomationRecordException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToDeleteCartException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\LogContextData;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\Store;

/**
 * Class StoreDeletedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class StoreDeletedObserver extends BaseAutomationObserver
{
    /**
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        /** @var Store $storeGroup */
        $storeGroup = $observer->getData('store');

        $this->deleteCartAutomation($storeGroup);
    }

    /**
     * Delete cart automation and cart records
     *
     * @param Store $store
     */
    private function deleteCartAutomation(Store $store): void
    {
        try {
            $this->storeAutomationService->delete($store->getId());
        } catch (FailedToDeleteAutomationRecordException $e) {
            Logger::logError(
                'Failed to delete cart record.',
                'Integration',
                [
                    new LogContextData('message', $e->getMessage()),
                    new LogContextData('trace', $e->getTraceAsString()),
                    new LogContextData('storeId', $store->getId())
                ]
            );
        } catch (FailedToDeleteCartException $e) {
            Logger::logError(
                'Failed to delete cart.',
                'Integration',
                [
                    new LogContextData('message', $e->getMessage()),
                    new LogContextData('trace', $e->getTraceAsString()),
                    new LogContextData('storeId', $store->getId())
                ]
            );
        }
    }
}
