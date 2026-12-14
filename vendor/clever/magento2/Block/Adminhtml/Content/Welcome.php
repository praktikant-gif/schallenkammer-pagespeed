<?php

namespace CleverReach\CleverReachIntegration\Block\Adminhtml\Content;

use CleverReach\CleverReachIntegration\CleverReachWebHooks\Handlers\GroupDeletedHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Contracts\TranslationService as BaseTranslateService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Language\TranslationService;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;

/**
 * Class Welcome
 *
 * @package CleverReach\CleverReachIntegration\Block\Adminhtml\Content
 */
class Welcome extends Template
{
    /**
     * @var UrlInterface
     */
    private $backendUrl;

    /**
     * Welcome constructor.
     *
     * @param Template\Context $context
     * @param UrlInterface $backendUrl
     * @param mixed[] $data
     */
    public function __construct(
        Template\Context $context,
        UrlInterface $backendUrl,
        array $data
    ) {
        $this->backendUrl = $backendUrl;
        parent::__construct($context, $data);
    }

    /**
     * Sets up values for welcome screen.
     *
     * @return array<string, mixed>
     */
    public function getWelcomeConfig(): array
    {
        $language = $this->getTranslationService()->getSystemLanguage();

        return [
            'checkStatusUrl' => $this->backendUrl->getUrl('cleverreach/auth/checkstatus'),
            'authUrl' => $this->getAuthService()->getAuthIframeUrl($language),
            'isGroupDeleted' => $this->getQueueService()->findLatestByType(GroupDeletedHandler::getClassName(), '', true) != null
        ];
    }

    /**
     * @return AuthorizationService
     */
    private function getAuthService(): AuthorizationService
    {
        /** @var AuthorizationService $authorizationService */
        $authorizationService = ServiceRegister::getService(AuthorizationService::CLASS_NAME);

        return $authorizationService;
    }

    /**
     * @return TranslationService
     */
    private function getTranslationService(): TranslationService
    {
        /** @var TranslationService $translationService */
        $translationService = ServiceRegister::getService(BaseTranslateService::CLASS_NAME);

        return $translationService;
    }

    /**
     * @return QueueService
     */
    private function getQueueService(): QueueService
    {
        /** @var QueueService $queueService */
        $queueService = ServiceRegister::getService(QueueService::CLASS_NAME);

        return $queueService;
    }
}
