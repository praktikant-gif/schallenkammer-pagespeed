<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders\Contracts;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\Contracts\OrderService as BaseOrderService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\DTO\OrderItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use Exception;

interface OrderService extends BaseOrderService
{
    /**
     * Get list of order items for given customer email.
     *
     * @param string $email
     *
     * @param bool $includeAllOrders
     *
     * @return OrderItem[]
     * @throws Exception
     */
    public function getOrderItemsByCustomerEmail(string $email, bool $includeAllOrders): array;

    /**
     * @return bool|null
     *
     * @throws QueryFilterInvalidParamException
     */
    public function areAllOrdersSynced(): ?bool;
}
