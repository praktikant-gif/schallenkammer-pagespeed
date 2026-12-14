<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\CartAutomation;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToCreateCartException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToDeleteAutomationRecordException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToDeleteCartException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Exceptions\FailedToUpdateCartException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\AutomationRecordService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\CartAutomationService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Contracts\StoreAutomationService as StoreAutomationServiceInterface;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Store\StoreService;

/**
 * Class AutomationService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation
 */
class StoreAutomationService implements StoreAutomationServiceInterface
{
    public const CLASS_NAME = __CLASS__;

    /**
     * @var StoreService
     */
    private $storeService;

    /**
     * StoreAutomationService constructor.
     *
     * @param StoreService $storeService
     */
    public function __construct(StoreService $storeService)
    {
        $this->storeService = $storeService;
    }

    /**
     * Provides cart automation identified by the id.
     *
     * @param mixed $storeId
     *
     * @return CartAutomation|null
     */
    public function get($storeId): ?CartAutomation
    {
        $storeId = $this->getConfigService()->getIntegrationName() . ' - ' . $storeId;

        $result = $this->getCartAutomationService()->findBy(['storeId' => $storeId]);

        return !empty($result[0]) ? $result[0] : null;
    }

    /**
     * Creates cart automation.
     *
     * @param $storeId
     *
     * @return CartAutomation
     *
     * @throws FailedToCreateCartException
     */
    public function create($storeId): CartAutomation
    {
        $store = $this->storeService->getStore((int)$storeId);
        if ($store === null) {
            throw new FailedToCreateCartException('Store not found.');
        }

        $cart = $this->get($storeId);
        if ($cart !== null) {
            return $cart;
        }

        $storeId = $this->getConfigService()->getIntegrationName() . ' - ' . $storeId;

        $automationName = $this->getConfigService()->getIntegrationName() . ' - Abandoned Cart - ' . $store->getName();
        $cart = $this->getCartAutomationService()->create(
            $storeId,
            $automationName,
            $this->getConfigService()->getIntegrationName(),
            ['delay' => 3]
        );

        return $cart;
    }

    /**
     * Deletes automation for a given shop.
     *
     * @param $storeId
     *
     * @throws FailedToDeleteAutomationRecordException
     * @throws FailedToDeleteCartException
     */
    public function delete($storeId): void
    {
        $cart = $this->get($storeId);

        if ($cart !== null) {
            $this->doDelete($cart->getId());
        }
    }

    /**
     * Updates cart delay.
     *
     * @param $storeId
     *
     * @param $delay
     *
     * @return CartAutomation
     *
     * @throws FailedToCreateCartException
     * @throws FailedToUpdateCartException
     * @throws FailedToUpdateCartException
     */
    public function updateDelay($storeId, $delay): CartAutomation
    {
        $delay = (int)$delay;
        $store = $this->storeService->getStore((int)$storeId);
        if ($store === null) {
            throw new FailedToCreateCartException('Store not found.');
        }

        $cart = $this->get($storeId);

        if ($cart === null) {
            throw new FailedToUpdateCartException('Cart not found for given store.');
        }

        $cart->setSettings(['delay' => $delay]);
        $this->getCartAutomationService()->update($cart);

        return $cart;
    }

    /**
     * Deletes cart automation.
     *
     * @param int $id
     *
     * @throws FailedToDeleteAutomationRecordException|FailedToDeleteCartException
     */
    private function doDelete(int $id): void
    {
        $this->getAutomationRecordService()->deleteBy([
            'automationId' => $id
        ]);

        $this->getCartAutomationService()->delete($id);
    }

    /**
     * Returns Config Service
     *
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }

    /**
     * Provides cart automation service.
     *
     * @return CartAutomationService
     */
    private function getCartAutomationService(): CartAutomationService
    {
        /** @var CartAutomationService $cartAutomationService */
        $cartAutomationService = ServiceRegister::getService(CartAutomationService::CLASS_NAME);

        return $cartAutomationService;
    }

    /**
     * Automation record service.
     *
     * @return AutomationRecordService
     */
    private function getAutomationRecordService(): AutomationRecordService
    {
        /** @var AutomationRecordService $automationRecordService */
        $automationRecordService = ServiceRegister::getService(AutomationRecordService::CLASS_NAME);

        return $automationRecordService;
    }
}
