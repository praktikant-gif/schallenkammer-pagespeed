<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings;

use CleverReach\CleverReachIntegration\Exceptions\InvalidSyncSettingsException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\DTO\BlacklistFilterConfig;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\Exceptions\StaticFilterNotValidException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\Exceptions\WildcardFilterNotValidException;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\Service\BlacklistFilterService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Contracts\BufferConfigurationInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Config\SyncService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Contracts\SyncSettingsService as BaseSyncSettingsService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\BuyerSyncSettings;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\ContactSyncSettings;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\SubscriberSyncSettings;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\SyncSettingsService;
use Exception;
use InvalidArgumentException;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\Result\JsonFactory;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\Contracts\BlacklistFilterService as BaseBlacklistFilterService;

/**
 * Class SaveSyncSettings
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Settings
 */
class SaveSyncSettings extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var SyncSettingsService
     */
    private $syncSettingsService;

    /**
     * SaveSyncSettings constructor.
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
     *
     * @throws Exception
     */
    public function execute(): Json
    {
        try {
            $this->saveFilterConfig();
            $this->saveServices();
            $this->saveIntervalConfig();

            return $this->resultJsonFactory->create()->setData(['success' => true]);
        } catch (InvalidSyncSettingsException $e) {
            return $this->resultJsonFactory->create()->setData(['success' => false, 'message' => $e->getMessage()]);
        } catch (StaticFilterNotValidException $e) {
            return $this->resultJsonFactory->create()->setData(
                [
                    'success' => false,
                    'message' => __('Static filter is not valid. Please enter up to 500 coma-separated emails.')
                ]
            );
        } catch (WildcardFilterNotValidException $e) {
            return $this->resultJsonFactory->create()->setData(
                [
                    'success' => false,
                    'message' => __(
                        'Wildcard filter pattern is not valid. Please use * for any sequence of characters and ? for any single character.'
                    )
                ]
            );
        } catch (InvalidArgumentException $e) {
            return $this->resultJsonFactory->create()->setData(
                [
                    'success' => false,
                    'message' => __(
                        $e->getMessage()
                    )
                ]
            );
        }
    }

    /**
     * Saves services
     *
     * @throws InvalidSyncSettingsException
     */
    private function saveServices(): void
    {
        $settings = $this->_request->getParam('syncSettings');
        $syncSettings = explode(',', $settings);
        $this->validate($syncSettings);
        $enabledServices = [
            ServiceRegister::getService(SubscriberSyncSettings::class),
        ];

        if (in_array('buyers', $syncSettings, true)) {
            $enabledServices[] = ServiceRegister::getService(BuyerSyncSettings::class);
        }

        if (in_array('contacts', $syncSettings, true)) {
            $enabledServices[] = ServiceRegister::getService(ContactSyncSettings::class);
        }
        /** @var SyncService[] $enabledServices */
        $services = $enabledServices;
        $this->getSyncService()->setEnabledServices($services);
    }

    /**
     * Validates sync settings params
     *
     * @param mixed $syncSettings
     *
     * @throws InvalidSyncSettingsException
     */
    private function validate($syncSettings): void
    {
        if (!in_array('subscribers', $syncSettings, true)) {
            throw new InvalidSyncSettingsException(__('Subscribers must be selected.'));
        }

        if (in_array('contacts', $syncSettings, true) &&
            !in_array('buyers', $syncSettings, true)) {
            throw new InvalidSyncSettingsException(__('Contacts cannot be selected without buyers.'));
        }
    }

    /**
     * @return SyncSettingsService
     */
    private function getSyncService(): SyncSettingsService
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

    /**
     * Saves filter configuration.
     *
     * @throws Exception
     */
    private function saveFilterConfig(): void
    {
        $blacklistFilter = json_decode($this->_request->getParam('blacklistFilter'));
        $this->validateFilterConfiguration($blacklistFilter);

        $this->getFilterService()->saveBlacklistFilterConfig(
            new BlacklistFilterConfig($blacklistFilter->type, $blacklistFilter->rule)
        );
    }

    /**
     * Checks if filter configuration is valid.
     *
     * @param mixed $blacklistFilter
     *
     * @return void
     *
     * @throws Exception
     */
    private function validateFilterConfiguration($blacklistFilter): void
    {
        if ($blacklistFilter === null || $blacklistFilter->type === null || $blacklistFilter->rule === null) {
            throw new Exception('Filter configuration not valid');
        }
    }

    private function saveIntervalConfig(): void
    {
        $intervalConfigParam = $this->_request->getParam('intervalSettings');

        if (!$intervalConfigParam) {
            return;
        }

        $intervalConfig = json_decode($intervalConfigParam, true);
        $this->getBufferConfigService()->saveInterval(
            '',
            $intervalConfig['intervalType'],
            ! empty($intervalConfig['customInterval']) ? (int)$intervalConfig['customInterval'] : 0,
            ! empty($intervalConfig['customTime']) ? $intervalConfig['customTime'] : 0
        );
    }

    /**
     * @return BufferConfigurationInterface
     */
    private function getBufferConfigService(): BufferConfigurationInterface
    {
        /** @var BufferConfigurationInterface $service */
        $service = ServiceRegister::getService(BufferConfigurationInterface::CLASS_NAME);

        return $service;
    }
}
