<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\FormService as BaseFormService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\Infrastructure\ConfigServiceInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Class ConfigService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class ConfigService extends Configuration implements ConfigServiceInterface
{
    /**
     * Minimal log level
     */
    public const MIN_LOG_LEVEL = 1;

    /**
     * @var Url
     */
    private $urlHelper;

    /**
     * Singleton instance of this class.
     *
     * @var $this
     */
    protected static $instance;

    public const INTEGRATION_NAME = 'Magento';
    public const CLIENT_ID = 'CFkMVkzRPM';
    public const CLIENT_SECRET = 'SNfWYY6lkdgxevBzCuq752MqOHKozzar';
    public const QUEUE_NAME = 'CleverReachDefault';

    /**
     * @inheridoc
     *
     * @param Url $urlHelper
     *
     * @return ConfigService
     */
    public function setUrlHelper(Url $urlHelper): ConfigService
    {
        $this->urlHelper = $urlHelper;

        return $this;
    }

    /**
     * @inheritdoc
     *
     * @throws NoSuchEntityException
     */
    public function getSystemUrl(): string
    {
        return $this->urlHelper->getBaseUrl();
    }

    /**
     * @inheritdoc
     * @throws NoSuchEntityException
     */
    public function getAsyncProcessUrl($guid): string
    {
        $params = ['guid' => $guid];
        if ($this->isAutoTestMode()) {
            $params['auto-test'] = 1;
        }

        return $this->urlHelper->getFrontUrl('cleverreach/async/process', $params);
    }

    /**
     * Retrieves default queue name
     *
     * @return string
     */
    public function getDefaultQueueName(): string
    {
        return self::QUEUE_NAME;
    }

    /**
     * Retrieves client id
     *
     * @return string
     */
    public function getClientId(): string
    {
        return self::CLIENT_ID;
    }

    /**
     * Retrieves integration name
     *
     * @return string
     */
    public function getIntegrationName(): string
    {
        return self::INTEGRATION_NAME;
    }

    /**
     * Retrieves client secret
     *
     * @return string
     */
    public function getClientSecret(): string
    {
        return self::CLIENT_SECRET;
    }

    /**
     * @inheridoc
     * @param int $time
     * @throws QueryFilterInvalidParamException
     */
    public function setOfflineModeCheckTime(int $time): void
    {
        $this->getConfigurationManager()->saveConfigValue('offlineModeCheckTime', $time, true);
    }

    /**
     * @inheridoc
     *
     * @throws QueryFilterInvalidParamException
     */
    public function getOfflineModeCheckTime(): int
    {
        return (int)$this->getConfigurationManager()->getConfigValue('offlineModeCheckTime', true);
    }


    /**
     * @inheridoc
     *
     * @throws QueryFilterInvalidParamException
     */
    public function getOrdersOlderThanOneYearIncluded(): bool
    {
        return $this->getConfigurationManager()->getConfigValue('ordersOlderThanOneYearIncluded', false);
    }

    /**
     * @inheridoc
     *
     * @throws QueryFilterInvalidParamException
     */
    public function setOrdersOlderThanOneYearIncluded(): void
    {
        $this->getConfigurationManager()->saveConfigValue('ordersOlderThanOneYearIncluded', true);
    }

    /**
     * @inheridoc
     *
     * @param $storeId
     * @return mixed|string
     * @throws QueryFilterInvalidParamException
     */
    public function getDefaultFormByStoreId($storeId)
    {
        $formId = $this->getConfigurationManager()->getConfigValue('defaultForm_' . $storeId);

        if ($formId === null) {
            /** @var BaseFormService $formService */
            $formService = ServiceRegister::getService(BaseFormService::CLASS_NAME);
            return $formService->getId();
        }

        return $formId;
    }

    /**
     * @inheridoc
     *
     * @param int $storeId
     * @param int $formApiId
     * @throws QueryFilterInvalidParamException
     */
    public function setDefaultFormByStoreId(int $storeId, int $formApiId): void
    {
        $this->getConfigurationManager()->saveConfigValue('defaultForm_' . $storeId, $formApiId);
    }
}
