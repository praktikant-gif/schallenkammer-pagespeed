<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\Contracts\BlacklistFilterService as BaseBlacklistFilterService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\Service\BlacklistFilterService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Contracts\SyncSettingsService as BaseSyncSettingsService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\SyncSettingsService;
use Exception;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;

/**
 * Class SyncSettings
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings
 */
class GetSyncSettings extends Action
{
    /**
     * @var SyncSettingsService
     */
    private $syncSettingsService;

    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * GetSyncSettings constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     */
    public function __construct(Context $context, JsonFactory $resultJsonFactory)
    {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
    }

    /**
     * @return Json
     */
    public function execute(): Json
    {
        try {
            $enabledServices = $this->getEnabledServicesFormatted();
            $filterConfiguration = $this->getFilterService()->getBlacklistFilterConfig() ?
                $this->getFilterService()->getBlacklistFilterConfig()->toArray() : [];

            return $this->resultJsonFactory->create()->setData(array_merge($enabledServices, $filterConfiguration));
        } catch (Exception $exception) {
            return $this->resultJsonFactory->create()->setData(
                ['success' => false, 'message' => $exception->getMessage()]
            );
        }
    }

    /**
     * Returns enabled services
     *
     * @return array<string, mixed>
     */
    private function getEnabledServicesFormatted(): array
    {
        $buyer = false;
        $contact = false;
        $enabledServices = $this->getSyncSettingsService()->getEnabledServices();

        foreach ($enabledServices as $service) {
            if ($service->getUuid() === 'buyer-service') {
                $buyer = true;
            }

            if ($service->getUuid() === 'contact-service') {
                $contact = true;
            }
        }

        return [
            'buyers' => $buyer,
            'contacts' => $contact
        ];
    }

    /**
     * @return SyncSettingsService
     */
    private function getSyncSettingsService(): SyncSettingsService
    {
        if ($this->syncSettingsService === null) {
            /** @var SyncSettingsService $syncService */
            $syncService = ServiceRegister::getService(BaseSyncSettingsService::CLASS_NAME);
            $this->syncSettingsService = $syncService;
        }

        return $this->syncSettingsService;
    }

    /**
     * Retrieves BlacklistFilterService.
     *
     * @return BlacklistFilterService
     */
    private function getFilterService(): BlacklistFilterService
    {
        /** @var BlacklistFilterService $filterService */
        $filterService = ServiceRegister::getService(BaseBlacklistFilterService::CLASS_NAME);

        return $filterService;
    }
}
