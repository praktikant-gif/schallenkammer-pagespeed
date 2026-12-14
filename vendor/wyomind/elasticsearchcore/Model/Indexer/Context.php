<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Model\Indexer;

use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Message\ManagerInterface as MessageManagerInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;
use Symfony\Component\Console\Output\ConsoleOutputFactory;
use Wyomind\ElasticsearchCore\Helper\Attribute;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Helper\IndexerFactory;
use Wyomind\ElasticsearchCore\Helper\JsonConfig;
use Wyomind\ElasticsearchCore\Helper\Log;
use Wyomind\ElasticsearchCore\Helper\Session;
use Wyomind\ElasticsearchCore\Model\Adapter;
use Wyomind\ElasticsearchCore\Model\ChangelogRepository;
use Wyomind\ElasticsearchCore\Model\Index;
use Wyomind\ElasticsearchCore\Model\ResourceModel\Config as ElsCoreConfig;
use Wyomind\Framework\Helper\Module;

/**
 * Class Context
 * @package Wyomind\ElasticsearchCore\Model\Indexer
 * 
 */
class Context
{
    /**
     * @var Wyomind\ElasticsearchCore\Helper\Progress
     */
    public $progressHelper;
    /**
     * @var EncryptorInterface
     */
    protected $_encryptor = null;
    /**
     * @var ManagerInterface
     */
    protected $_eventManager = null;
    /**
     * @var ChangelogRepository
     */
    protected $changelogRepository;
    /**
     * @var ObjectManagerInterface
     */
    protected $objectManager = null;

    /**
     * @var DateTime
     */
    protected $_coreDate = null;

    /**
     * @var UrlInterface
     */
    protected $_urlBuilder = null;

    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager = null;

    /**
     * @var ConsoleOutputFactory
     */
    protected $_consoleOutputFactory = null;
    /**
     * @var Attribute
     */
    protected $_attributeHelper = null;
    /**
     * @var IndexerFactory
     */
    protected $_indexerHelperFactory = null;
    /**
     * @var JsonConfig
     */
    protected $_jsonConfigHelper = null;
    /**
     * @var Log
     */
    protected $_logHelper = null;
    /**
     * @var Session
     */
    protected $_sessionHelper = null;
    /**
     * @var Adapter
     */
    protected $_adapter = null;
    /**
     * @var Index
     */
    protected $_indexModel = null;
    /**
     * @var Wyomind\ElasticsearchCore\Model\ResourceModel\Config
     */
    protected $_configResourceModel = null;
    /**
     * @var MessageManagerInterface
     */
    private $_messageManager = null;
    /**
     * @var Module
     */
    private $_framework;
    /**
     * @var Config
     */
    private $_configHelper = null;

    /**
     * Context constructor.
     * @param EncryptorInterface $encryptor
     * @param ManagerInterface $eventManager
     * @param MessageManagerInterface $messageManager
     * @param ObjectManagerInterface $objectManager
     * @param DateTime $coreDate
     * @param UrlInterface $urlBuilder
     * @param StoreManagerInterface $storeManager
     * @param ConsoleOutputFactory $consoleOutputFactory
     * @param Module $framework
     * @param Attribute $attributeHelper
     * @param Config $configHelper
     * @param IndexerFactory $indexerHelperFactory
     * @param JsonConfig $jsonConfigHelper
     * @param Log $logHelper
     * @param Session $sessionHelper
     * @param Adapter $adapter
     * @param Index $indexModel
     * @param ElsCoreConfig $configResourceModel
     * @param ChangelogRepository $changelogRepository
     */
    public function __construct(
        EncryptorInterface      $encryptor,
        ManagerInterface        $eventManager,
        MessageManagerInterface $messageManager,
        ObjectManagerInterface  $objectManager,
        DateTime                $coreDate,
        UrlInterface            $urlBuilder,
        StoreManagerInterface   $storeManager,
        ConsoleOutputFactory    $consoleOutputFactory,
        Module                  $framework,
        Attribute               $attributeHelper,
        Config                  $configHelper,
        IndexerFactory          $indexerHelperFactory,
        JsonConfig              $jsonConfigHelper,
        Log                     $logHelper,
        Session                 $sessionHelper,
        Adapter                 $adapter,
        Index                   $indexModel,
        ElsCoreConfig           $configResourceModel,
        ChangelogRepository     $changelogRepository
    ) {
        $this->_encryptor = $encryptor;
        $this->_eventManager = $eventManager;
        $this->_messageManager = $messageManager;
        $this->objectManager = $objectManager;
        $this->_coreDate = $coreDate;
        $this->_urlBuilder = $urlBuilder;
        $this->_storeManager = $storeManager;
        $this->_consoleOutputFactory = $consoleOutputFactory;
        $this->_framework = $framework;
        $this->_attributeHelper = $attributeHelper;
        $this->_configHelper = $configHelper;
        $this->_indexerHelperFactory = $indexerHelperFactory;
        $this->_jsonConfigHelper = $jsonConfigHelper;
        $this->_logHelper = $logHelper;
        $this->_sessionHelper = $sessionHelper;
        $this->_adapter = $adapter;
        $this->_indexModel = $indexModel;
        $this->_configResourceModel = $configResourceModel;
        $this->progressHelper = $this->objectManager->create('\Wyomind\ElasticsearchCore\Helper\Progress');
        $this->changelogRepository = $changelogRepository;
    }

    /**
     * @return Wyomind\ElasticsearchCore\Helper\Progress
     */
    public function getProgressHelper()
    {
        return $this->progressHelper;
    }

    /**
     * @return ChangelogRepository
     */
    public function getChangelogRepository()
    {
        return $this->changelogRepository;
    }


    /**
     * @return \Magento\InventoryIndexer\Model\StockIndexTableNameResolver\Proxy
     */
    public function getStockIndexTableNameResolver()
    {
        if ($this->_framework->moduleIsEnabled("Magento_InventoryIndexer") && $this->_framework->moduleIsEnabled("Magento_Inventory")) {
            if (class_exists("\Magento\InventoryIndexer\Model\StockIndexTableNameResolver")) {
                return $this->objectManager->get("\Magento\InventoryIndexer\Model\StockIndexTableNameResolver");
            }
        }
        return null;
    }

    /**
     * @return \Magento\InventorySalesApi\Api\StockResolverInterface\Proxy
     */
    public function getStockResolver()
    {
        if ($this->_framework->moduleIsEnabled("Magento_InventoryIndexer") && $this->_framework->moduleIsEnabled("Magento_Inventory")) {
            if (class_exists("\Magento\InventorySales\Model\StockResolver")) {
                return $this->objectManager->get("\Magento\InventorySales\Model\StockResolver");
            }
        }
        return null;
    }


    public function getReservationsIndexTable()
    {
        if ($this->_framework->moduleIsEnabled("Magento_Inventory") && $this->_framework->moduleIsEnabled("Magento_InventoryIndexer")) {
            if (class_exists("\Magento\InventoryIndexer\Indexer\Stock\ReservationsIndexTable")) {
                return $this->objectManager->get("\Magento\InventoryIndexer\Indexer\Stock\ReservationsIndexTable");
            }
        }
        return null;
    }

    public function getPrepareReservationsIndexData()
    {
        if ($this->_framework->moduleIsEnabled("Magento_Inventory") && $this->_framework->moduleIsEnabled("Magento_InventoryIndexer")) {
            if (class_exists("\Magento\InventoryIndexer\Indexer\Stock\PrepareReservationsIndexData")) {
                return $this->objectManager->get("\Magento\InventoryIndexer\Indexer\Stock\PrepareReservationsIndexData");
            }
        }
        return null;
    }

    public function getSourceItemCollection()
    {
        if ($this->_framework->moduleIsEnabled("Magento_Inventory")) {
            if (class_exists("\Magento\Inventory\Model\ResourceModel\Source\Collection")) {
                return $this->objectManager->get("\Magento\Inventory\Model\ResourceModel\Source\Collection");
            }
        }
        return null;
    }

    public function getSelectBuilder()
    {
        if ($this->_framework->moduleIsEnabled("Magento_InventoryIndexer") && $this->_framework->moduleIsEnabled("Magento_InventoryIndexer")) {
            if (class_exists("\Magento\InventoryIndexer\Indexer\SelectBuilder")) {
                return $this->objectManager->get("\Magento\InventoryIndexer\Indexer\SelectBuilder");
            }
        }
        return null;
    }


    /**
     * @return EncryptorInterface|null
     */
    public function getEncryptor()
    {
        return $this->_encryptor;
    }

    /**
     * @return ManagerInterface
     */
    public function getEventManager()
    {
        return $this->_eventManager;
    }

    /**
     * @return MessageManagerInterface
     */
    function getMessageManager()
    {
        return $this->_messageManager;
    }

    /**
     * @return ObjectManagerInterface
     */
    public function getObjectManager()
    {
        return $this->objectManager;
    }

    /**
     * @return DateTime
     */
    public function getCoreDate()
    {
        return $this->_coreDate;
    }

    /**
     * @return UrlInterface|null
     */
    public function getUrlBuilder()
    {
        return $this->_urlBuilder;
    }

    /**
     * @return StoreManagerInterface
     */
    public function getStoreManager()
    {
        return $this->_storeManager;
    }

    /**
     * @return ConsoleOutputFactory
     */
    public function getConsoleOutputFactory()
    {
        return $this->_consoleOutputFactory;
    }

    /**
     * @return Module
     */
    public function getFramework()
    {
        return $this->_framework;
    }

    /**
     * @return Attribute
     */
    public function getAttributeHelper()
    {
        return $this->_attributeHelper;
    }

    /**
     * @return Config
     */

    public function getConfigHelper()
    {
        return $this->_configHelper;
    }

    /**
     * @return IndexerFactory
     */
    public function getIndexerHelperFactory()
    {
        return $this->_indexerHelperFactory;
    }

    /**
     * @return JsonConfig
     */
    public function getJsonConfigHelper()
    {
        return $this->_jsonConfigHelper;
    }

    /**
     * @return Log
     */
    public function getLogHelper()
    {
        return $this->_logHelper;
    }

    /**
     * @return Session
     */
    public function getSessionHelper()
    {
        return $this->_sessionHelper;
    }

    /**
     * @return Adapter
     */
    public function getAdapter()
    {
        return $this->_adapter;
    }

    /**
     * @return Index
     */
    public function getIndexModel()
    {
        return $this->_indexModel;
    }


    /**
     * @return Wyomind\ElasticsearchCore\Model\ResourceModel\Config|null
     */
    public function getResourceModelConfig()
    {
        return $this->_configResourceModel;
    }
}
