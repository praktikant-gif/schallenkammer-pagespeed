<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Events\Event;
use CleverReach\CleverReachIntegration\Repository\CrMailingRepository;
use Magento\Catalog\Model\Session;
use Magento\Framework\Event\Observer;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;

/**
 * Class OrderCreatedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class OrderCreatedObserver extends BaseObserver
{
    /**
     * @var Session
     */
    private $catalogSession;
    /**
     * @var CrMailingRepository
     */
    private $crMailingRepository;

    /**
     * OrderCreatedObserver constructor.
     *
     * @param Session $catalogSession
     * @param CrMailingRepository $crMailingRepository
     */
    public function __construct(
        Session $catalogSession,
        CrMailingRepository $crMailingRepository
    ) {
        $this->catalogSession = $catalogSession;
        $this->crMailingRepository = $crMailingRepository;
    }

    /**
     * @param Observer $observer
     *
     * @throws LocalizedException
     */
    public function execute(Observer $observer): void
    {
        /** @var Order $order */
        $order = $observer->getData('order');

        // this event propagates some objects that we are not interested in
        if ($order === null) {
            return;
        }

        $mailingId = $this->catalogSession->getData('mailingId');

        if ($mailingId) {
            $this->crMailingRepository->saveCrMailing($order->getId(), $mailingId);
        }

        $this->getEventHandler()->handle(Event::buyerUpdated($order->getCustomerEmail()));
    }
}
