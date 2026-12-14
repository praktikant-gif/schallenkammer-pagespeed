<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Uninstall;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Http\TokenProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\Http\Proxy;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\GroupEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\ReceiverEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\WebHookEvent\Http\Proxy as WebHookProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\DynamicContentService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Events\FormEventsService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\GroupService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Uninstall\Contracts\UninstallService as UninstallServiceInterface;
use Magento\Framework\App\ResourceConnection;

/**
 * Class UninstallService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class UninstallService implements UninstallServiceInterface
{
    /**
     * @var ResourceConnection
     */
    private $resource;

    /**
     * UninstallService constructor.
     *
     * @param ResourceConnection $resourceConnection
     */
    public function __construct(ResourceConnection $resourceConnection)
    {
        $this->resource = $resourceConnection;
    }

    /**
     * Removes all plugin data
     */
    public function removeData(): void
    {
        $this->deleteEvents();
        $this->deleteDynamicContent();
        $this->revokeOAuth();
        $this->removeRecordsFromDatabase();
    }

    /**
     * Delete Receiver events
     */
    private function deleteEvents(): void
    {
        /** @var GroupService $groupService */
        $groupService = ServiceRegister::getService(GroupService::CLASS_NAME);
        $groupId = $groupService->getId();

        if ($groupId === '') {
            return;
        }

        /** @var FormEventsService $formEventsService */
        $formEventsService = ServiceRegister::getService(FormEventsService::CLASS_NAME);
        $formType = $formEventsService->getType();

        /** @var ReceiverEventsService $receiverEventsService */
        $receiverEventsService = ServiceRegister::getService(ReceiverEventsService::CLASS_NAME);
        $receiverType = $receiverEventsService->getType();

        /** @var GroupEventsService $groupEventsService */
        $groupEventsService = ServiceRegister::getService(GroupEventsService::CLASS_NAME);
        $groupEventsType = $groupEventsService->getType();

        /** @var WebHookProxy $webHookProxy */
        $webHookProxy = ServiceRegister::getService(WebHookProxy::CLASS_NAME);

        try {
            $webHookProxy->deleteEvent($groupId, $formType);
        } catch (BaseException $e) {
            Logger::logError("Unable to delete form event because: {$e->getMessage()}", 'Integration');
        }

        try {
            $webHookProxy->deleteEvent($groupId, $receiverType);
        } catch (BaseException $e) {
            Logger::logError("Unable to delete receiver event because: {$e->getMessage()}", 'Integration');
        }

        try {
            $webHookProxy->deleteEvent($groupId, $groupEventsType);
        } catch (BaseException $e) {
            Logger::logError("Unable to delete group event because: {$e->getMessage()}", 'Integration');
        }
    }

    /**
     * Deletes dynamic content
     */
    private function deleteDynamicContent(): void
    {
        /** @var DynamicContentService $dynamicContentService */
        $dynamicContentService = ServiceRegister::getService(DynamicContentService::CLASS_NAME);

        try {
            $contentIds = $dynamicContentService->getCreatedDynamicContentIds();
            /** @var Proxy $dynamicContentProxy */
            $dynamicContentProxy = ServiceRegister::getService(Proxy::CLASS_NAME);

            foreach ($contentIds as $contentId) {
                try {
                    $dynamicContentProxy->deleteContent($contentId);
                } catch (BaseException $e) {
                    Logger::logError("Unable to delete dynamic content because: {$e->getMessage()}", 'Integration');
                }
            }
        } catch (QueryFilterInvalidParamException $e) {
            Logger::logError("Unable to delete dynamic content because: {$e->getMessage()}", 'Integration');
        }
    }

    /**
     * Removes Oauth tokens from db
     *
     * @return void
     */
    private function revokeOAuth(): void
    {
        try {
            $this->getTokenProxy()->revoke();
            /** @var AuthorizationService $authService */
            $authService = ServiceRegister::getService(AuthorizationService::CLASS_NAME);
            $authService->setAuthInfo();
            $authService->setUserInfo();
            $authService->setIsOffline(false);
        } catch (BaseException $e) {
            Logger::logError(
                "Failed to revoke access token because: {$e->getMessage()}",
                'Integration'
            );
        }
    }

    /**
     * Truncates cleverreach_entity table
     *
     * @return void
     */
    private function removeRecordsFromDatabase(): void
    {
        $connection = $this->resource->getConnection();
        $tableName = $this->resource->getTableName('cleverreach_entity');
        $sql = "truncate " . $tableName . ";";
        $connection->query($sql);
        $automationTableName = $this->resource->getTableName('cleverreach_automation');
        $automationSql = "truncate " . $automationTableName . ";";
        $connection->query($automationSql);
        $dataResourcesTableName = $this->resource->getTableName('cleverreach_data_resources_entity');
        $dataResourcesSql = "truncate " . $dataResourcesTableName . ";";
        $connection->query($dataResourcesSql);
    }

    /**
     * @return TokenProxy
     */
    private function getTokenProxy(): TokenProxy
    {
        /** @var TokenProxy $tokenProxy */
        $tokenProxy = ServiceRegister::getService(TokenProxy::class);

        return $tokenProxy;
    }
}
