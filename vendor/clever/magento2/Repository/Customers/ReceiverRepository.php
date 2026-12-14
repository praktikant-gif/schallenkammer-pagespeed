<?php

namespace CleverReach\CleverReachIntegration\Repository\Customers;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Receiver;

/**
 * Interface ReceiverRepository
 *
 * @package CleverReach\CleverReachIntegration\Repository\Customers
 */
interface ReceiverRepository
{
    /**
     * Get number of receivers.
     *
     * @return int
     */
    public function count(): int;

    /**
     * Get receiver by email.
     *
     * @param string $email
     * @param bool $includeAllOrders
     *
     * @return mixed[] | null
     */
    public function getByEmail(string $email, bool $includeAllOrders): ?array;

    /**
     * Retrieves list of receivers identified by the provided emails.
     *
     * @param string[]|null $emails
     * @param bool $includeAllOrders
     *
     * @return mixed[]
     */
    public function getByEmails($emails, bool $includeAllOrders): array;

    /**
     * Retrieves list of receiver emails provided by the integration.
     *
     * @return string[]
     */
    public function getEmails(): array;

    /**
     * Update receiver.
     *
     * @param Receiver $receiver
     *
     * @return void
     */
    public function update(Receiver $receiver): void;

    /**
     * Create receiver.
     *
     * @param Receiver $receiver
     *
     * @param int $storeId
     * @return void
     */
    public function create(Receiver $receiver, int $storeId): void;

    /**
     * Delete receiver.
     *
     * @param string $email
     *
     * @return void
     */
    public function delete(string $email): void;
}
