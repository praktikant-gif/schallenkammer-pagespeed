<?php

namespace CleverReach\CleverReachIntegration\Observer;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\DTO\Tag\Tag;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\Configuration\SyncConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Tasks\Composite\ReceiverSyncTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\Tasks\CreateSegmentsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Observer\Helper\WebsiteHelper;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Store\Model\Website;

/**
 * Class WebsiteSavedObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class WebsiteSavedObserver extends BaseObserver
{
    /**
     * @var mixed[] $recipientsEmails;
     */
    private static $recipientsEmails;

    /**
     * @var Tag $tagForDelete
     */
    private static $tagForDelete;

    /** @var RequestInterface  */
    private $request;

    /**
     * WebsiteSavedObserver constructor.
     *
     * @param RequestInterface $request
     */
    public function __construct(RequestInterface $request)
    {
        $this->request = $request;
    }

    /**
     * @param Observer $observer
     *
     * @throws QueryFilterInvalidParamException
     */
    public function execute(Observer $observer): void
    {
        /** @var Event $event */
        $event = $observer->getData('event');
        /** @var Website $website */
        $website = $observer->getData('website');
        // params are needed to determine if new or update
        $params = $this->request->getParam('website');

        if ($event->getData('name') === 'website_save_before') {
            $this->saveValuesForUpdate($website->getId());
        } else {
            if (!empty($params['website_id'])) {
                $this->enqueueTask(new ReceiverSyncTask(new SyncConfiguration(self::$recipientsEmails, [self::$tagForDelete])));
            }

            $this->enqueueTask(new CreateSegmentsTask());
        }
    }

    /**
     * Saves values for next event
     *
     * @param mixed $websiteId
     */
    private function saveValuesForUpdate($websiteId): void
    {
        if (!empty($websiteId)) {
            self::$recipientsEmails = WebsiteHelper::getRecipientsEmails($websiteId);
            self::$tagForDelete = WebsiteHelper::getWebsiteTag($websiteId);
        }
    }
}
