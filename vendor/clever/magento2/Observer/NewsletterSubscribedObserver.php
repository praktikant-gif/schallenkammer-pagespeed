<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Events\Event;
use Magento\Framework\Event\Observer;
use Magento\Newsletter\Model\Subscriber;

/**
 * Class NewsletterSubscribedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class NewsletterSubscribedObserver extends BaseObserver
{
    /**
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        /** @var Subscriber $subscriber */
        $subscriber = $observer->getEvent()->getData('subscriber');

        $this->syncRecipient($subscriber);
    }

    /**
     * Sync recipient based on it's role
     *
     * @param Subscriber $subscriber
     */
    private function syncRecipient(Subscriber $subscriber): void
    {
        $this->getEventHandler()->handle(Event::subscriberUpdated($subscriber->getEmail()));

        if ($subscriber->getStatus() === Subscriber::STATUS_SUBSCRIBED) {
            $this->getEventHandler()->handle(Event::subscriberSubscribed($subscriber->getEmail()));
        } elseif ($subscriber->getStatus() === Subscriber::STATUS_UNSUBSCRIBED) {
            $this->getEventHandler()->handle(Event::subscriberUnsubscribed($subscriber->getEmail()));
        }
    }
}
