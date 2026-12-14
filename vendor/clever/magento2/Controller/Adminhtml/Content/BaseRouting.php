<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Content;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\AutoConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Interfaces\TaskRunnerWakeup;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService as BaseQueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\TaskRunnerWakeupService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\Backend\Model\View\Result\Page as PageModel;

/**
 * Class BaseRouting
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Content
 */
class BaseRouting extends Action
{
    // STATE CODES
    protected const AUTO_CONFIGURE_STATE_CODE = 'autoconfigure';
    protected const WELCOME_STATE_CODE = 'welcome';
    protected const REFRESH_STATE_CODE = 'refresh';
    protected const INITIAL_SYNC_SETTINGS_STATE_CODE = 'initialsyncsettings';
    protected const DASHBOARD_STATE_CODE = 'dashboard';
    protected const FORMS_STATE_CODE = 'forms';
    protected const ABANDONED_CART_STATE_CODE = 'abandonedcart';
    protected const SETTINGS_STATE_CODE = 'settings';

    // ROUTES
    protected const AUTO_CONFIG_ROUTE = 'cleverreach/content/autoconfigure';
    protected const WELCOME_ROUTE = 'cleverreach/content/welcome';
    protected const REFRESH_ROUTE = 'cleverreach/content/refresh';
    protected const INITIAL_SYNC_SETTINGS_ROUTE = 'cleverreach/content/initialsyncsettings';
    protected const DASHBOARD_ROUTE = 'cleverreach/content/dashboard';
    protected const FORMS_ROUTE = 'cleverreach/content/forms';
    protected const ABANDONED_CART_ROUTE = 'cleverreach/content/abandonedcart';
    protected const SETTINGS_ROUTE = 'cleverreach/content/settings';

    public const ADMIN_RESOURCE = 'CleverReach_CleverReachIntegration::cleverreach';

    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * @var QueueItem
     */
    private $initialSyncTask;

    /**
     * @var bool
     */
    private $isInitialSyncTaskLoaded = false;

    /**
     * @var ConfigService
     */
    private $configService;

    /**
     * @var QueueService
     */
    private $queueService;

    /**
     * @var AuthorizationService
     */
    private $authService;

    /**
     * @var TaskRunnerWakeupService
     */
    private $taskRunnerWakeupService;

    /**
     * @var Http
     */
    private $request;

    /**
     * Initialize Group Controller
     *
     * @param Context $context
     * @param Http $request
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        Http $request,
        PageFactory $resultPageFactory
    ) {
        parent::__construct($context);
        $this->request = $request;
        $this->resultPageFactory = $resultPageFactory;
    }

    /**
     * Returns current state of the import process
     *
     * @return Page
     */
    public function execute(): Page
    {
        $this->getTaskRunnerWakeupService()->wakeup();

        $this->redirectHandler();

        $this->_view->loadLayout();

        /** @var PageModel $resultPage */
        $resultPage = $this->resultPageFactory->create();
        $resultPage->getConfig()->getTitle()->prepend('CleverReach');
        $resultPage->setActiveMenu('CleverReach_CleverReachIntegration::cleverreach_menu');

        return $resultPage;
    }

    /**
     * Main plugin router
     */
    protected function redirectHandler(): bool
    {
        if (!$this->isAutoConfigured()) {
            $this->redirectIfNecessary(self::AUTO_CONFIGURE_STATE_CODE, self::AUTO_CONFIG_ROUTE);
            return true;
        }

        // If auth token is not present in the configuration, welcome page should be displayed.
        if (!$this->isAuthorized()) {
            $this->redirectIfNecessary(self::WELCOME_STATE_CODE, self::WELCOME_ROUTE);
            return true;
        }

        if ($this->isUserOffline()) {
            $this->redirectIfNecessary(self::REFRESH_STATE_CODE, self::REFRESH_ROUTE);
            return true;
        }

        if (!$this->isInitialSyncEnqueued()) {
            $this->redirectIfNecessary(self::INITIAL_SYNC_SETTINGS_STATE_CODE, self::INITIAL_SYNC_SETTINGS_ROUTE);
            return true;
        }

        // If initial sync task is currently in progress, initial sync status page should be displayed.
        if ($this->isInitialSyncInProgress()) {
            $this->redirectIfNecessary(self::DASHBOARD_STATE_CODE, self::DASHBOARD_ROUTE);
            return true;
        }
        return false;
    }

    /**
     * Redirect helper function
     *
     * @param string $currentAction
     * @param string $redirectUrl
     *
     * @return ResponseInterface|void
     */
    protected function redirectIfNecessary(string $currentAction, string $redirectUrl)
    {
        $actionName = $this->request->getActionName();

        if ($actionName !== $currentAction) {
            return $this->_redirect($redirectUrl);
        }
    }

    /**
     * Check if user is authorized with CleverReach.
     *
     * @return bool
     */
    private function isAuthorized(): bool
    {
        try {
            $accessToken = $this->getAuthService()->getAuthInfo()->getAccessToken();
        } catch (BaseException $e) {
            return false;
        }

        return $accessToken !== null && $accessToken !== '';
    }

    /**
     * Checks if auto configured
     *
     * @return bool
     */
    private function isAutoConfigured(): bool
    {
        return $this->getConfigService()->getAutoConfigurationState() === AutoConfiguration::STATE_SUCCEEDED;
    }

    /**
     * Loads initial sync task.
     */
    private function loadInitialSyncTask(): void
    {
        if (!$this->isInitialSyncTaskLoaded) {
            $this->initialSyncTask = $this->getQueueService()->findLatestByType('InitialSyncTask');
        }

        $this->isInitialSyncTaskLoaded = true;
    }

    /**
     * Checks if initial sync task has already been enqueued.
     *
     * @return bool
     */
    private function isInitialSyncEnqueued(): bool
    {
        $this->loadInitialSyncTask();

        return $this->initialSyncTask !== null;
    }

    /**
     * Checks if initial sync task is in progress.
     *
     * @return bool
     */
    private function isInitialSyncInProgress(): bool
    {
        $this->loadInitialSyncTask();
        $inProgressStatuses = [QueueItem::CREATED, QueueItem::QUEUED, QueueItem::IN_PROGRESS];

        return $this->initialSyncTask !== null
            && in_array($this->initialSyncTask->getStatus(), $inProgressStatuses, true);
    }


    /**
     * Check if credentials are valid
     *
     * @return bool
     */
    private function isUserOffline(): bool
    {
        return $this->getAuthService()->getFreshOfflineStatus();
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        if ($this->configService === null) {
            /** @var ConfigService $configService */
            $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
            $this->configService = $configService;
        }

        return $this->configService;
    }

    /**
     * @return QueueService
     */
    private function getQueueService(): QueueService
    {
        if ($this->queueService === null) {
            /** @var QueueService $queueService */
            $queueService = ServiceRegister::getService(BaseQueueService::CLASS_NAME);
            $this->queueService = $queueService;
        }

        return $this->queueService;
    }

    /**
     * @return AuthorizationService
     */
    private function getAuthService(): AuthorizationService
    {
        if ($this->authService === null) {
            /** @var AuthorizationService $authorizationService */
            $authorizationService = ServiceRegister::getService(AuthorizationService::class);
            $this->authService = $authorizationService;
        }

        return $this->authService;
    }

    /**
     * @return TaskRunnerWakeupService
     */
    private function getTaskRunnerWakeupService(): TaskRunnerWakeupService
    {
        if ($this->taskRunnerWakeupService === null) {
            /** @var TaskRunnerWakeupService $taskRunnerWakeupService */
            $taskRunnerWakeupService = ServiceRegister::getService(TaskRunnerWakeup::CLASS_NAME);
            $this->taskRunnerWakeupService = $taskRunnerWakeupService;
        }

        return $this->taskRunnerWakeupService;
    }
}
