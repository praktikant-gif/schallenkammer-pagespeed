<?php

namespace CleverReach\CleverReachIntegration\Observer\Automation;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Contracts\GroupService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\AutomationRecord;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\CartAutomation;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToCreateAutomationRecordException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToDeleteAutomationRecordException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToUpdateAutomationRecordException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\AutomationRecordService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\LogContextData;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\QuoteService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\StoreAutomationService;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Quote\Api\Data\CartInterface;
use Magento\Quote\Model\Quote;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Class BaseAutomationObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer\Automation
 */
abstract class BaseAutomationObserver implements ObserverInterface
{
    /**
     * @var QuoteService
     */
    protected $quoteService;

    /**
     * @var StoreAutomationService
     */
    protected $storeAutomationService;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * BaseAutomationObserver constructor.
     *
     * @param QuoteService $quoteService
     * @param StoreAutomationService $storeAutomationService
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        QuoteService $quoteService,
        StoreAutomationService $storeAutomationService,
        StoreManagerInterface $storeManager
    ) {
        $this->quoteService = $quoteService;
        $this->storeAutomationService = $storeAutomationService;
        $this->storeManager = $storeManager;
    }

    /**
     * @param Quote $quote
     * @param string $customerEmail
     * @param bool $refreshSchedule
     */
    protected function createOrUpdateRecord(Quote $quote, string $customerEmail, bool $refreshSchedule = false): void
    {
        if ((empty($customerEmail) && !$refreshSchedule) || $quote == null || $quote->isEmpty()) {
            return;
        }

        // must be string, cause the Magento sometimes provides string and sometimes int for the store id.
        $automation = $this->storeAutomationService->get((string)$quote->getStoreId());

        // if there is not automation for that store
        if ($automation === null || !$automation->isActive() || $automation->getStatus() !== 'created') {
            return;
        }

        $record = $this->getAutomationRecordService()->findBy(
            [
                'cartId' => (string)$quote->getId()
            ]
        );

        if (count($record) > 0) {
            try {
                $record = $record[0];
                if (!empty($customerEmail) && $record->getEmail() !== $customerEmail) {
                    $record->setEmail($customerEmail);
                    $this->getAutomationRecordService()->update($record);
                }

                if ($refreshSchedule) {
                    $this->getAutomationRecordService()->refreshScheduleTime($record);
                }
            } catch (FailedToUpdateAutomationRecordException $e) {
                Logger::logError(
                    'Failed to refresh schedule time on automation record.',
                    'Integration',
                    [
                        new LogContextData('message', $e->getMessage()),
                        new LogContextData('trace', $e->getTraceAsString())
                    ]
                );
            }
        } else {
            if (empty($customerEmail)) {
                return;
            }

            $this->createRecord($automation, $quote, $customerEmail);
        }
    }

    /**
     * @param CartAutomation $automation
     * @param Quote|CartInterface $quote
     * @param string $customerEmail
     */
    private function createRecord(CartAutomation $automation, $quote, string $customerEmail): void
    {
        try {
            $record = new AutomationRecord();
            $record->setAutomationId($automation->getId());
            $record->setCartId((string)$quote->getId());
            $record->setGroupId($this->getGroupService()->getId());
            $record->setEmail($customerEmail);

            $this->getAutomationRecordService()->create($record);
        } catch (FailedToCreateAutomationRecordException $e) {
            Logger::logError(
                'Failed to update cart record.',
                'Integration',
                [
                    new LogContextData('message', $e->getMessage()),
                    new LogContextData('trace', $e->getTraceAsString())
                ]
            );
        }
    }

    /**
     * @param int $quoteId
     */
    protected function deleteRecord(int $quoteId): void
    {
        if (empty($quoteId)) {
            return;
        }

        try {
            $this->getAutomationRecordService()->deleteBy(['cartId' => (string)$quoteId, 'isRecovered' => false]);
        } catch (FailedToDeleteAutomationRecordException $e) {
            Logger::logError(
                'Failed to delete cart record.',
                'Integration',
                [
                    new LogContextData('message', $e->getMessage()),
                    new LogContextData('trace', $e->getTraceAsString()),
                    new LogContextData('cartId', $quoteId)
                ]
            );
        }
    }

    /**
     * Provides automation record service.
     *
     * @return AutomationRecordService
     */
    protected function getAutomationRecordService(): AutomationRecordService
    {
        /** @var AutomationRecordService $automationRecordService */
        $automationRecordService = ServiceRegister::getService(AutomationRecordService::CLASS_NAME);

        return $automationRecordService;
    }

    /**
     * Provides group service.
     *
     * @return GroupService
     */
    protected function getGroupService(): GroupService
    {
        /** @var GroupService $groupService */
        $groupService = ServiceRegister::getService(GroupService::CLASS_NAME);

        return $groupService;
    }

    /**
     * Checks if abandoned cart is enabled.
     *
     * @return bool
     *
     * @throws NoSuchEntityException
     */
    protected function isAbandonedCartFunctionsEnabled(): bool
    {
        $storeId = $this->storeManager->getStore()->getId();
        $cartAutomation = $this->storeAutomationService->get($storeId);

        return $cartAutomation !== null && $cartAutomation->getStatus() === 'created';
    }
}
