<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Mailing\Contracts\DefaultMailingService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Mailing\DTO\MailingContent;

/**
 * Class MailingService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class MailingService implements DefaultMailingService
{
    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return __('My first Magento2 email');
    }

    /**
     * @inheritDoc
     */
    public function getSubject(): string
    {
        return __('This is my first newsletter with CleverReach');
    }

    /**
     * @inheritDoc
     */
    public function getContent(): MailingContent
    {
        $content = new MailingContent();
        $content->setType('html/text');
        $content->setText('');
        $content->setHtml('');

        return $content;
    }
}
