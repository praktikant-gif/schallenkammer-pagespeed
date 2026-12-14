<?php

namespace CleverReach\CleverReachIntegration\Repository\Orders;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\DTO\OrderItem;

/**
 * Interface OrderItemRepositoryInterface
 *
 * @package CleverReach\CleverReachIntegration\Repository\Orders
 */
interface OrderItemRepositoryInterface
{
    /**
     * Retrieves list of order items for a given order id.
     *
     * @param string | int $orderId Order identification.
     *
     * @return OrderItem[]
     */
    public function getOrderItems($orderId): array;

    /**
     * Get guest buyer by email.
     *
     * @param string $email
     *
     * @return mixed
     */
    public function getGuestBuyerByEmail(string $email);

    /**
     * Retrieves list of  guest buyer identified by the provided emails.
     *
     * @param string[] | null $emails
     *
     * @return mixed
     */
    public function getGuestBuyerByEmails(?array $emails);

    /**
     * Retrieves list of  guest buyer emails provided by the integration.
     *
     * @return string[]
     */
    public function getGuestBuyerEmails(): array;

    /**
     * Returns true if quote have connected record in sales_order table
     *
     * @param mixed $quoteId
     *
     * @return bool
     */
    public function quoteHasOrder($quoteId): bool;
}
