<?php

namespace CleverReach\CleverReachIntegration\Controller\Auth;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\DTO\AuthInfo;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Http\AuthProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Tasks\Composite\ConnectTask;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\AuthService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Schedule\ScheduleService;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\JsonFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Result\PageFactory;

/**
 * Class Callback
 *
 * @package CleverReach\CleverReachIntegration\Controller\Auth
 */
class Callback extends Action
{
    /**
     * @var JsonFactory
     */
    private $resultJsonFactory;

    /**
     * @var PageFactory
     */
    private $resultPageFactory;

    /**
     * @var AuthProxy
     */
    private $authProxy;

    /**
     * @var AuthService
     */
    private $authService;

    /**
     * @var QueueService
     */
    private $queueService;

    /**
     * @var ConfigService
     */
    private $configService;
    /**
     * @var UrlInterface
     */
    private $url;

    /**
     * Callback constructor.
     *
     * @param Context $context
     * @param JsonFactory $resultJsonFactory
     * @param PageFactory $resultPageFactory
     * @param UrlInterface $url
     */
    public function __construct(
        Context $context,
        JsonFactory $resultJsonFactory,
        PageFactory $resultPageFactory,
        UrlInterface $url
    ) {
        parent::__construct($context);
        $this->resultJsonFactory = $resultJsonFactory;
        $this->resultPageFactory = $resultPageFactory;
        $this->url = $url;
    }

    /**
     * Dispatch request
     *
     * @return ResultInterface
     * @throws NoSuchEntityException
     */
    public function execute(): ResultInterface
    {
        try {
            $code = $this->_request->getParam('code');

            if (empty($code)) {
                return $this->resultJsonFactory->create()->setData([
                    'status'  => false,
                    'message' => __('Wrong parameters. Code not set.'),
                ]);
            }

            $isRefresh = $this->_request->getParam('isRefresh');
            $authInfo = $this->getAuthProxy()->getAuthInfo($code, $this->getAuthService()->getRedirectURL($isRefresh));

            if ($isRefresh) {
                $tokenInfo = $this->getTokenInfo($authInfo);
                $userInfo = $this->getAuthService()->getUserInfo();
                if (($userInfo->getId() !== (string)$tokenInfo->client_id)) {
                    return $this->resultPageFactory->create();
                }
            }

            $this->getAuthService()->setAuthInfo($authInfo);
            $this->getAuthService()->setIsOffline(false);

            $this->getQueueService()->enqueue(
                $this->getConfigService()->getDefaultQueueName(),
                new ConnectTask()
            );

            if (!$isRefresh) {
                $this->getScheduleService()->registerSchedules();
            }
        } catch (BaseException $e) {
            Logger::logError($e->getMessage(), 'Integration');
        }


        return $this->resultPageFactory->create()
            ->setHeader('Content-Security-Policy', 'frame-ancestors ' . $this->url->getBaseUrl());
    }

    /**
     * Retrieves token info.
     *
     * @param AuthInfo $authInfo
     *
     * @return mixed
     */
    private function getTokenInfo(AuthInfo $authInfo)
    {
        $accessToken = $authInfo->getAccessToken();
        $parts = explode('.', $accessToken);

        return json_decode(
            base64_decode(str_replace('_', '/', str_replace('-', '+', $parts[1]))),
            false
        );
    }

    /**
     * Retrieves auth proxy.
     *
     * @return AuthProxy
     */
    private function getAuthProxy(): AuthProxy
    {
        if ($this->authProxy === null) {
            /** @var AuthProxy $authProxy */
            $authProxy = ServiceRegister::getService(AuthProxy::CLASS_NAME);
            $this->authProxy = $authProxy;
        }

        return $this->authProxy;
    }

    /**
     * Retrieves auth service.
     *
     * @return AuthService
     */
    private function getAuthService(): AuthService
    {
        if ($this->authService === null) {
            /** @var AuthService $authService */
            $authService =  ServiceRegister::getService(AuthorizationService::CLASS_NAME);
            $this->authService = $authService;
        }

        return $this->authService;
    }

    /**
     * @return QueueService
     */
    private function getQueueService(): QueueService
    {
        if ($this->queueService === null) {
            /** @var QueueService $queueService */
            $queueService = ServiceRegister::getService(QueueService::CLASS_NAME);
            $this->queueService = $queueService;
        }

        return $this->queueService;
    }

    /**
     * Retrieves ConfigService.
     *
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
     * @return ScheduleService
     */
    private function getScheduleService(): ScheduleService
    {
        /** @var ScheduleService $scheduleService */
        $scheduleService = ServiceRegister::getService(ScheduleService::CLASS_NAME);

        return $scheduleService;
    }
}
