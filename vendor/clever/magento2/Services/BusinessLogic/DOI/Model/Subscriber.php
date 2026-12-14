<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI\Model;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DoubleOptIn\DTO\DoiData;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DoubleOptIn\DTO\DoubleOptInEmail;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DoubleOptIn\Tasks\SendDoubleOptInEmailsTask;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Serializer;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Exceptions\QueueStorageUnavailableException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService as BaseQueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Task;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\DOI\DoubleOptInService;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\Api\DataObjectHelper;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Response\RedirectInterface;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\MailException;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Translate\Inline\StateInterface;
use Magento\Newsletter\Helper\Data;
use Magento\Newsletter\Model\Subscriber as MagentoSubscriber;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

class Subscriber extends MagentoSubscriber
{
    /**
     * @var RedirectInterface
     */
    protected $_redirect;

    /**
     * @var DoubleOptInService
     */
    private $doiService;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param Data $newsletterData
     * @param ScopeConfigInterface $scopeConfig
     * @param TransportBuilder $transportBuilder
     * @param StoreManagerInterface $storeManager
     * @param Session $customerSession
     * @param CustomerRepositoryInterface $customerRepository
     * @param AccountManagementInterface $customerAccountManagement
     * @param StateInterface $inlineTranslation
     * @param DoubleOptInService $doiService
     * @param RedirectInterface $redirect
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param mixed[] $data
     * @param DateTime|null $dateTime
     * @param CustomerInterfaceFactory|null $customerFactory
     * @param DataObjectHelper|null $dataObjectHelper
     */
    public function __construct(
        Context $context,
        Registry $registry,
        Data $newsletterData,
        ScopeConfigInterface $scopeConfig,
        TransportBuilder $transportBuilder,
        StoreManagerInterface $storeManager,
        Session $customerSession,
        CustomerRepositoryInterface $customerRepository,
        AccountManagementInterface $customerAccountManagement,
        StateInterface $inlineTranslation,
        DoubleOptInService $doiService,
        RedirectInterface $redirect,
        AbstractResource $resource = null,
        AbstractDb $resourceCollection = null,
        array $data = [],
        DateTime $dateTime = null,
        CustomerInterfaceFactory $customerFactory = null,
        DataObjectHelper $dataObjectHelper = null
    ) {
        parent::__construct(
            $context,
            $registry,
            $newsletterData,
            $scopeConfig,
            $transportBuilder,
            $storeManager,
            $customerSession,
            $customerRepository,
            $customerAccountManagement,
            $inlineTranslation,
            $resource,
            $resourceCollection,
            $data,
            $dateTime,
            $customerFactory,
            $dataObjectHelper
        );

        $this->doiService = $doiService;
        $this->_redirect = $redirect;
    }

    /**
     * Sends out confirmation email
     *
     * @return MagentoSubscriber
     *
     * @throws MailException
     * @throws LocalizedException
     * @throws QueryFilterInvalidParamException
     */
    public function sendConfirmationRequestEmail(): MagentoSubscriber
    {
        // @phpstan-ignore-next-line
        if ($this->getImportMode()) {
            return $this;
        }

        $storeId = $this->_storeManager->getStore()->getId();
        $isCleverreachDOIActive = $this->doiService->isDoubleOptInTurnedOn($storeId);

        $magentoEmailTemplateExists = $this->_scopeConfig->getValue(
            self::XML_PATH_CONFIRM_EMAIL_TEMPLATE,
            ScopeInterface::SCOPE_STORE
        );

        if (!($magentoEmailTemplateExists || $isCleverreachDOIActive)
            || !$this->_scopeConfig->getValue(
                self::XML_PATH_CONFIRM_EMAIL_IDENTITY,
                ScopeInterface::SCOPE_STORE
            )
        ) {
            return $this;
        }

        // Check if CleverReach double opt-in is active
        if ($isCleverreachDOIActive) {
            $formId = $this->getConfigService()->getDefaultFormByStoreId($storeId);
            $email = $this->getSubscriberEmail();

            $doiEmail = new DoubleOptInEmail($formId, 'activate', $email, $this->createDoiData());

            $this->enqueueTask(new SendDoubleOptInEmailsTask([$doiEmail]));
            return $this;
        }

        $this->inlineTranslation->suspend();

        $this->_transportBuilder->setTemplateIdentifier(
            $this->_scopeConfig->getValue(
                self::XML_PATH_CONFIRM_EMAIL_TEMPLATE,
                ScopeInterface::SCOPE_STORE
            )
        )->setTemplateOptions(
            [
                'area' => Area::AREA_FRONTEND,
                'store' => $this->_storeManager->getStore()->getId(),
            ]
        )->setTemplateVars(
            [
                'subscriber' => $this,
                'store' => $this->_storeManager->getStore(),
                'subscriber_data' => [
                    'confirmation_link' => $this->getConfirmationLink(),
                ],
            ]
        )->setFrom(
            $this->_scopeConfig->getValue(
                self::XML_PATH_CONFIRM_EMAIL_IDENTITY,
                ScopeInterface::SCOPE_STORE
            )
        )->addTo(
            $this->getEmail(),
            // @phpstan-ignore-next-line
            $this->getName()
        );
        $transport = $this->_transportBuilder->getTransport();
        $transport->sendMessage();

        $this->inlineTranslation->resume();

        return $this;
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }

    /**
     * Creates DoiData.
     *
     * @return DoiData
     */
    private function createDoiData(): DoiData
    {
        return new DoiData($_SERVER['REMOTE_ADDR'], $this->_redirect->getRefererUrl(), $_SERVER['HTTP_USER_AGENT']);
    }

    /**
     * @param Task $task
     *
     * @throws QueryFilterInvalidParamException
     */
    private function enqueueTask(Task $task): void
    {
        try {
            /** @var QueueService $queueService */
            $queueService = ServiceRegister::getService(BaseQueueService::CLASS_NAME);
            $queueService->enqueue($this->getConfigService()->getDefaultQueueName(), $task);
        } catch (QueueStorageUnavailableException $ex) {
            $message = json_encode([
                'Message' => 'Failed to enqueue task ' . $task->getType(),
                'ExceptionMessage' => $ex->getMessage(),
                'ExceptionTrace' => $ex->getTraceAsString(),
                'ShopData' => Serializer::serialize($task)
            ]);
            Logger::logDebug((string)$message, 'Integration');
        }
    }
}
