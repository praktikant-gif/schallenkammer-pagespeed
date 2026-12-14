<?php

namespace CleverReach\CleverReachIntegration\Services\Infrastructure;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;

interface ConfigServiceInterface
{
    /**
     * @param Url $urlHelper
     *
     * @return ConfigService
     */
    public function setUrlHelper(Url $urlHelper): ConfigService;

    /**
     * Sets offline mode check time.
     *
     * @param int $time
     *
     * @throws QueryFilterInvalidParamException
     */
    public function setOfflineModeCheckTime(int $time): void;

    /**
     * Provides offline mode check time.
     *
     * @return int
     *
     * @throws QueryFilterInvalidParamException
     */
    public function getOfflineModeCheckTime(): int;

    /**
     * Gets ordersOlderThanOneYearIncluded config value.
     *
     * @return bool
     *
     * @throws QueryFilterInvalidParamException
     */
    public function getOrdersOlderThanOneYearIncluded(): bool;

    /**
     * Sets ordersOlderThanOneYearIncluded config value.
     *
     * @throws QueryFilterInvalidParamException
     */
    public function setOrdersOlderThanOneYearIncluded(): void;

    /**
     * @param int|string $storeId
     * @return int|string
     * @throws QueryFilterInvalidParamException
     */
    public function getDefaultFormByStoreId($storeId);

    /**
     * @param int $storeId
     * @param int $formApiId
     * @throws QueryFilterInvalidParamException
     */
    public function setDefaultFormByStoreId(int $storeId, int $formApiId): void;
}
