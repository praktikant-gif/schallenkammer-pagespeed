<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners\GroupDeletedListener;
use CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners\ReceiverCreatedListener;
use CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners\ReceiverSubscribedListener;
use CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners\ReceiverUnsubscribedListener;
use CleverReach\CleverReachIntegration\CleverReachWebHooks\Listeners\ReceiverUpdatedListener;
use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\RegistrationService as BaseRegistrationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BootstrapComponent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DoubleOptIn\Http\Proxy as DoiProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\Contracts\DynamicContentService as DynamicContentServiceInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Contracts\BufferingEventsHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Entities\EventsBufferEntity;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Handler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\Repositories\BufferConfigurationRepositoryInterface;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\EventsBuffering\TickHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Field\Contracts\FieldService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\Entities\Form;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\FormEventsService as BaseFormEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Form\FormService as BaseFormService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Events\GroupDeletedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\Events\GroupEventBus;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\GroupService as BaseGroupService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Language\Contracts\TranslationService as BaseTranslationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Mailing\Contracts\DefaultMailingService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\AutomationRecord;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\CartAutomation;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\Required\AutomationWebhooksService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Interfaces\Required\CartAutomationTriggerService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Tasks\Trigger\Filter\FilterChain;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Notification\Contracts\NotificationService as BaseNotificationService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Order\Contracts\OrderService as BaseOrderService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverCreatedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverEventBus;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverSubscribedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverUnsubscribedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Events\ReceiverUpdatedEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\Merger\MergerRegistry;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Receiver\ReceiverEventsService as BaseReceiverEventsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\Models\Schedule;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Scheduler\ScheduleTickHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Segment\Contracts\SegmentService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Stats\Entity\Stats;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SupportConsole\Contracts\SupportService as BaseSupportService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Contracts\SyncSettingsService as BaseSyncSettingsService;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Entities\EnabledServicesChangeLog;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Events\EnabledServicesSetEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Events\SyncSettingsEventBus;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SyncSettings\Listeners\InitialSyncTaskEnqueuer;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\TaskExecution\QueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigEntity;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\AutoConfiguration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Http\HttpClient;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Interfaces\ShopLoggerAdapter;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryClassException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\RepositoryRegistry;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Concrete\JsonSerializer;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Serializer\Serializer;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\ArchivedQueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\Process;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueItem;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\QueueService as BaseQueueService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\TaskExecution\TaskEvents\TickEvent;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Utility\Events\EventBus;
use CleverReach\CleverReachIntegration\Repository\ArchivedQueueItemRepository;
use CleverReach\CleverReachIntegration\Repository\AutomationRepository;
use CleverReach\CleverReachIntegration\Repository\BaseRepository;
use CleverReach\CleverReachIntegration\Repository\BufferConfigRepository;
use CleverReach\CleverReachIntegration\Repository\DataResourcesRepository;
use CleverReach\CleverReachIntegration\Repository\EventsBufferRepository;
use CleverReach\CleverReachIntegration\Repository\QueueItemRepository;
use CleverReach\CleverReachIntegration\Repository\ScheduleRepository;
use CleverReach\CleverReachIntegration\Repository\StatsRepository;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Multistore\TriggerService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Multistore\WebhooksService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\QuoteService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Trigger\Filter\StoreFilter;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\Trigger\Filter\UserFilter;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Events\GroupEventsService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Language\TranslationService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ProductSearch\ProductSearchService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\BuyerService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\ContactService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Customers\SubscriberService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Events\FormEventsService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Events\ReceiverEventsService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Forms\FormService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Merger\BuyerMerger;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Merger\SubscriberMerger;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Orders\OrderService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Product\ProductService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Schedule\ScheduleService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Segment\SegmentsService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Store\StoreService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\BuyerSyncSettings;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\ContactSyncSettings;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\SubscriberSyncSettings;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\SyncSettings\SyncSettingsService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Tag\TagService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Uninstall\UninstallService;
use CleverReach\CleverReachIntegration\Services\Infrastructure\InitServiceInterface;
use CleverReach\CleverReachIntegration\Services\Infrastructure\LoggerService;
use CleverReach\CleverReachIntegration\User\OfflineModeTickHandler;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Group\GroupEventsService as BaseGroupEventsService;
use InvalidArgumentException;
use Magento\Directory\Model\CountryFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\MaintenanceMode;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\Module\ModuleListInterface;

/**
 * Class InitService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class InitService implements InitServiceInterface
{
    /** @var bool */
    private static $servicesRegistered = false;

    /**
     * @var CountryFactory
     */
    private $countryFactory;

    /**
     * @var ScopeConfigInterface
     */
    private $scopeConfig;

    /**
     * @var Url
     */
    private $urlHelper;

    /**
     * @var TagService
     */
    private $tagService;

    /**
     * @var ReceiverEventsService
     */
    private $receiverEventsService;

    /**
     * @var FormEventsService
     */
    private $formEventsService;

    /**
     * @var BuyerService
     */
    private $buyerService;

    /**
     * @var ContactService
     */
    private $contactService;

    /**
     * @var SubscriberService
     */
    private $subscriberService;

    /**
     * @var OrderService
     */
    private $orderService;

    /**
     * @var ProductSearchService
     */
    private $productSearchService;

    /**
     * @var NotificationService
     */
    private $notificationService;

    /**
     * @var ProductMetadataInterface $productMetadata
     */
    private $productMetadata;

    /**
     * @var ModuleListInterface $moduleList
     */
    private $moduleList;

    /**
     * @var StoreService
     */
    private $storeService;

    /**
     * @var QuoteService
     */
    private $quoteService;

    /**
     * @var ProductService
     */
    private $productService;

    /**
     * @var MaintenanceMode
     */
    private $maintenanceMode;

    /**
     * @var UninstallService
     */
    private $uninstallService;

    /**
     * @var GroupEventsService
     */
    private $groupEventsService;

    public function __construct(
        CountryFactory           $countryFactory,
        ScopeConfigInterface     $scopeConfig,
        Url                      $urlHelper,
        TagService               $tagService,
        ReceiverEventsService    $receiverEventsService,
        FormEventsService        $formEventsService,
        BuyerService             $buyerService,
        ContactService           $contactService,
        SubscriberService        $subscriberService,
        OrderService             $orderService,
        ProductSearchService     $productSearchService,
        NotificationService      $notificationService,
        ProductMetadataInterface $productMetadata,
        ModuleListInterface      $moduleList,
        StoreService             $storeService,
        QuoteService             $quoteService,
        ProductService           $productService,
        MaintenanceMode          $maintenanceMode,
        UninstallService         $uninstallService,
        GroupEventsService       $groupEventsService
    ) {
        $this->countryFactory = $countryFactory;
        $this->scopeConfig = $scopeConfig;
        $this->urlHelper = $urlHelper;
        $this->tagService = $tagService;
        $this->receiverEventsService = $receiverEventsService;
        $this->formEventsService = $formEventsService;
        $this->buyerService = $buyerService;
        $this->contactService = $contactService;
        $this->subscriberService = $subscriberService;
        $this->orderService = $orderService;
        $this->productSearchService = $productSearchService;
        $this->notificationService = $notificationService;
        $this->productMetadata = $productMetadata;
        $this->moduleList = $moduleList;
        $this->storeService = $storeService;
        $this->quoteService = $quoteService;
        $this->productService = $productService;
        $this->maintenanceMode = $maintenanceMode;
        $this->uninstallService = $uninstallService;
        $this->groupEventsService = $groupEventsService;
    }

    public function init(): void
    {
        if (self::$servicesRegistered) {
            return;
        }

        $this->registerServices();

        try {
            $this->registerRepositories();
        } catch (RepositoryClassException $e) {
            // Don't do nothing if repository is already register
        }

        $this->registerEvents();

        BootstrapComponent::initProxies();

        // init events
        BootstrapComponent::init();

        $this->registerPipelines();
    }

    /**
     * @return void
     */
    private function registerServices(): void
    {
        BootstrapComponent::initServices();

        try {
            ServiceRegister::registerService(
                Configuration::CLASS_NAME,
                function () {
                    return ConfigService::getInstance()->setUrlHelper($this->urlHelper);
                }
            );

            /** @var Configuration $configService */
            $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

            ServiceRegister::registerService(
                BaseTranslationService::CLASS_NAME,
                function () {
                    return new TranslationService();
                }
            );

            ServiceRegister::registerService(
                AuthorizationService::CLASS_NAME,
                function () {
                    return new AuthService($this->urlHelper);
                }
            );

            ServiceRegister::registerService(
                BaseRegistrationService::CLASS_NAME,
                function () {
                    return new RegistrationService(
                        $this->countryFactory,
                        $this->scopeConfig
                    );
                }
            );

            ServiceRegister::registerService(
                ShopLoggerAdapter::CLASS_NAME,
                function () {
                    return LoggerService::getInstance();
                }
            );

            ServiceRegister::registerService(
                Serializer::CLASS_NAME,
                function () {
                    return new JsonSerializer();
                }
            );

            ServiceRegister::registerService(
                BaseGroupService::CLASS_NAME,
                function () {
                    return new GroupService();
                }
            );

            ServiceRegister::registerService(
                TagService::CLASS_NAME,
                function () {
                    return $this->tagService;
                }
            );

            ServiceRegister::registerService(
                SegmentService::CLASS_NAME,
                function () {
                    return new SegmentsService($this->tagService);
                }
            );

            ServiceRegister::registerService(
                BaseFormService::CLASS_NAME,
                function () {
                    return new FormService();
                }
            );

            ServiceRegister::registerService(
                BaseReceiverEventsService::CLASS_NAME,
                function () {
                    return $this->receiverEventsService;
                }
            );

            ServiceRegister::registerService(
                BaseFormEventsService::CLASS_NAME,
                function () {
                    return $this->formEventsService;
                }
            );

            ServiceRegister::registerService(
                FieldService::CLASS_NAME,
                function () {
                    return new ReceiverFieldsService();
                }
            );

            ServiceRegister::registerService(
                DynamicContentServiceInterface::CLASS_NAME,
                function () use ($configService) {
                    return new DynamicContentService($configService, $this->urlHelper);
                }
            );

            ServiceRegister::registerService(
                DefaultMailingService::CLASS_NAME,
                function () {
                    return new MailingService();
                }
            );

            ServiceRegister::registerService(
                BaseQueueService::CLASS_NAME,
                function () {
                    return new QueueService();
                }
            );

            ServiceRegister::registerService(
                BaseOrderService::CLASS_NAME,
                function () {
                    return $this->orderService;
                }
            );

            ServiceRegister::registerService(
                SubscriberService::CLASS_NAME,
                function () {
                    return $this->subscriberService;
                }
            );

            ServiceRegister::registerService(
                BuyerService::CLASS_NAME,
                function () {
                    return $this->buyerService;
                }
            );

            ServiceRegister::registerService(
                ContactService::CLASS_NAME,
                function () {
                    return $this->contactService;
                }
            );

            MergerRegistry::register(
                BuyerMerger::CLASS_NAME,
                function () {
                    return BuyerMerger::getInstance();
                }
            );

            MergerRegistry::register(
                SubscriberMerger::CLASS_NAME,
                function () {
                    return SubscriberMerger::getInstance();
                }
            );

            ServiceRegister::registerService(
                DefaultMailingService::CLASS_NAME,
                function () {
                    return new MailingService();
                }
            );

            ServiceRegister::registerService(
                SubscriberSyncSettings::class,
                function () {
                    return new SubscriberSyncSettings();
                }
            );

            ServiceRegister::registerService(
                ContactSyncSettings::class,
                function () {
                    return new ContactSyncSettings();
                }
            );

            ServiceRegister::registerService(
                BuyerSyncSettings::class,
                function () {
                    return new BuyerSyncSettings();
                }
            );

            ServiceRegister::registerService(
                BaseSyncSettingsService::CLASS_NAME,
                function () {
                    return new SyncSettingsService();
                }
            );

            ServiceRegister::registerService(
                ProductSearchService::CLASS_NAME,
                function () {
                    return $this->productSearchService;
                }
            );

            ServiceRegister::registerService(
                ScheduleService::CLASS_NAME,
                function () {
                    return new ScheduleService();
                }
            );

            ServiceRegister::registerService(
                BaseGroupEventsService::CLASS_NAME,
                function () {
                    return $this->groupEventsService;
                }
            );

            /** @var HttpClient $httpClient */
            $httpClient = ServiceRegister::getService(HttpClient::CLASS_NAME);

            ServiceRegister::registerService(
                AutoConfiguration::class,
                function () use ($configService, $httpClient) {
                    return new AutoConfiguration(
                        $configService,
                        $httpClient
                    );
                }
            );

            ServiceRegister::registerService(
                BaseNotificationService::class,
                function () {
                    return $this->notificationService;
                }
            );

            ServiceRegister::registerService(
                BaseSupportService::CLASS_NAME,
                function () {
                    return new SupportService(
                        $this->urlHelper,
                        $this->productMetadata,
                        $this->moduleList,
                        $this->uninstallService
                    );
                }
            );

            /** @var AuthorizationService $authService */
            $authService = ServiceRegister::getService(AuthorizationService::CLASS_NAME);

            ServiceRegister::registerService(
                DoiProxy::CLASS_NAME,
                function () use ($httpClient, $authService) {
                    return new DoiProxy(
                        $httpClient,
                        $authService
                    );
                }
            );

            ServiceRegister::registerService(
                AutomationWebhooksService::class,
                function () {
                    return new WebhooksService($this->urlHelper);
                }
            );

            ServiceRegister::registerService(
                UninstallService::class,
                function () {
                    return $this->uninstallService;
                }
            );

            ServiceRegister::registerService(
                CartAutomationTriggerService::class,
                function () {
                    return new TriggerService(
                        $this->quoteService,
                        $this->storeService,
                        $this->productService
                    );
                }
            );

            ServiceRegister::registerService(
                Store\Contracts\StoreService::class,
                function () {
                    return $this->storeService;
                }
            );

            ServiceRegister::registerService(
                BufferingEventsHandler::class,
                static function () {
                    return new Handler();
                }
            );

            ServiceRegister::registerService(
                BufferConfigurationRepositoryInterface::class,
                function () {
                    return new BufferConfigRepository();
                }
            );

            self::$servicesRegistered = true;

        } catch (InvalidArgumentException $exception) {
            // Don't do nothing if service is already register
        }
    }

    /**
     *
     * @throws RepositoryClassException
     */
    private function registerRepositories(): void
    {
        RepositoryRegistry::registerRepository(QueueItem::getClassName(), QueueItemRepository::class);
        RepositoryRegistry::registerRepository(Process::getClassName(), BaseRepository::getClassName());
        RepositoryRegistry::registerRepository(Schedule::class, ScheduleRepository::class);
        RepositoryRegistry::registerRepository(
            ArchivedQueueItem::getClassName(),
            ArchivedQueueItemRepository::getClassName()
        );

        RepositoryRegistry::registerRepository(Form::class, DataResourcesRepository::getClassName());
        RepositoryRegistry::registerRepository(
            EnabledServicesChangeLog::getClassName(),
            DataResourcesRepository::getClassName()
        );
        RepositoryRegistry::registerRepository(ConfigEntity::class, DataResourcesRepository::getClassName());
        RepositoryRegistry::registerRepository(Stats::getClassName(), StatsRepository::class);

        RepositoryRegistry::registerRepository(AutomationRecord::getClassName(), AutomationRepository::getClassName());
        RepositoryRegistry::registerRepository(CartAutomation::getClassName(), AutomationRepository::getClassName());
        RepositoryRegistry::registerRepository(EventsBufferEntity::getClassName(), EventsBufferRepository::getClassName());
    }

    private function registerEvents(): void
    {
        SyncSettingsEventBus::getInstance()->when(
            EnabledServicesSetEvent::CLASS_NAME,
            InitialSyncTaskEnqueuer::class . '::handle'
        );

        ReceiverEventBus::getInstance()->when(
            ReceiverCreatedEvent::CLASS_NAME,
            ReceiverCreatedListener::class . '::handle'
        );

        ReceiverEventBus::getInstance()->when(
            ReceiverUpdatedEvent::CLASS_NAME,
            ReceiverUpdatedListener::class . '::handle'
        );

        ReceiverEventBus::getInstance()->when(
            ReceiverSubscribedEvent::CLASS_NAME,
            ReceiverSubscribedListener::class . '::handle'
        );

        ReceiverEventBus::getInstance()->when(
            ReceiverUnsubscribedEvent::CLASS_NAME,
            ReceiverUnsubscribedListener::class . '::handle'
        );

        EventBus::getInstance()->when(
            TickEvent::CLASS_NAME,
            OfflineModeTickHandler::class . '::handle'
        );

        EventBus::getInstance()->when(
            TickEvent::CLASS_NAME,
            [new ScheduleTickHandler(), 'handle']
        );

        EventBus::getInstance()->when(
            TickEvent::CLASS_NAME,
            [new TickHandler(), 'handle']
        );

        GroupEventBus::getInstance()->when(
            GroupDeletedEvent::CLASS_NAME,
            GroupDeletedListener::class . '::handle'
        );
    }

    private function registerPipelines(): void
    {
        FilterChain::append(new StoreFilter($this->maintenanceMode, $this->storeService));
        FilterChain::append(new UserFilter());
    }
}
