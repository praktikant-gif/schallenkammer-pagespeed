<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */


namespace Wyomind\ElasticsearchCore\Model\Indexer;

use Generator;
use Magento\Catalog\Api\Data\ProductAttributeInterface;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Event\ManagerInterface as EventManagerInterface;
use Magento\Framework\Message\ManagerInterface as MessageManagerInterface;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\UrlInterface;
use Magento\InventoryIndexer\Model\StockIndexTableNameResolver\Proxy;
use Magento\InventorySalesApi\Api\StockResolverInterface\Proxy as StockResolverInterfaceProxy;
use Magento\Store\Model\StoreManagerInterface;
use Symfony\Component\Console\Output\ConsoleOutputFactory;
use Wyomind\ElasticsearchCore\Helper\Attribute;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\IndexerFactory;
use Wyomind\ElasticsearchCore\Helper\JsonConfig;
use Wyomind\ElasticsearchCore\Helper\Log;
use Wyomind\ElasticsearchCore\Helper\Progress;
use Wyomind\ElasticsearchCore\Helper\Session;
use Wyomind\ElasticsearchCore\Model\Adapter;
use Wyomind\ElasticsearchCore\Model\ChangelogRepository;
use Wyomind\ElasticsearchCore\Model\Index;
use Wyomind\ElasticsearchCore\Model\ResourceModel\Config as ELSCoreConfig;
use Wyomind\Framework\Helper\Module;

/**
 * 
 */
abstract class AbstractIndexer
{
    /**
     * @var array
     * @link https://www.elastic.co/guide/en/elasticsearch/reference/current/analysis-lang-analyzer.html
     */
    const LANGUAGES = [
        'arabic', 'armenian', 'basque', 'brazilian', 'bulgarian', 'catalan', 'cjk', 'czech', 'danish', 'dutch',
        'english', 'finnish', 'french', 'galician', 'german', 'greek', 'hindi', 'hungarian', 'indonesian', 'irish',
        'italian', 'latvian', 'lithuanian', 'norwegian', 'persian', 'portuguese', 'romanian', 'russian', 'sorani',
        'spanish', 'swedish', 'turkish', 'thai'
    ];
    const TOKENIZERS = [
        'standard', 'letter', 'lowercase', 'whitespace', 'uax-url-email', 'classic', 'thai', 'n-gram', 'edge-n-gram',
        'keyword', 'pattern', 'simple-pattern', 'char-group', 'simple-pattern-split', 'path'
    ];
    const ANALYZERS = [
        'fingerprint', 'keyword', 'pattern', 'simple', 'standard', 'stop', 'whitespace'
    ];
    /**
     * @var string
     */
    public $name = 'Abstract';
    /**
     * @var string
     */
    public $type = 'abstract';
    public $updatedAt = null;
    public $lastIndexDate = null;
    public $reindexed = null;
    /** @var int */
    public $updateMode = Indexer::UPDATE_MODE_ON_SAVE;
    /** @var string */
    public $comment = 'Abstract indexer';
    /**
     * @var Module
     */
    public $framework = null;
    public $forceIds = [];
    /**
     * @var EncryptorInterface|null
     */
    protected $encryptor = null;
    /**
     * @var EventManagerInterface
     */
    protected $eventManager = null;
    /**
     * @var ObjectManagerInterface
     */
    protected $objectManager = null;
    /**
     * @var DateTime
     */
    protected $coreDate = null;
    /**
     * @var UrlInterface|null
     */
    protected $urlBuilder = null;
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager = null;
    /**
     * @var ConsoleOutputFactory
     */
    protected $consoleOutputFactory = null;
    /**
     * @var Attribute
     */
    protected $attributeHelper = null;
    /**
     * @var Config
     */
    protected $configHelper = null;
    /**
     * @var IndexerFactory
     */
    protected $indexerHelperFactory = null;
    /**
     * @var JsonConfig
     */
    protected $jsonConfigHelper = null;
    /**
     * @var Log
     */
    protected $logHelper = null;
    /**
     * @var Session
     */
    protected $sessionHelper = null;
    /**
     * @var Adapter
     */
    protected $adapter = null;
    /**
     * @var Index
     */
    protected $indexModel = null;
    /**
     * @var ELSCoreConfig|null
     */
    protected $resourceModelConfig = null;
    /**
     * @var Proxy|null
     */
    protected $stockIndexTableNameResolver;
    /**
     * @var StockResolverInterfaceProxy|null
     */
    protected $stockResolver;
    /**
     * @var mixed|null
     */
    protected $selectBuilder = null;
    /**
     * @var mixed|null
     */
    protected $sourceCollection;
    /**
     * @var int
     */
    protected $storesRatio = 0;
    /**
     * @var int
     */
    protected $additionalPercent = 0;
    /**
     * @var int
     */
    protected $nbEntitiesIndexed = 0;
    /**
     * @var Progress
     */
    protected $progressHelper;
    /**
     * @var ChangelogRepository
     */
    protected $changelogRepository;
    /**
     * @var MessageManagerInterface
     */
    private $messageManager = null;

    protected $prepareReservationsIndexData = null;

    protected $reservationsIndexTable = null;

    /**
     * AbstractIndexer constructor.
     * @param Context $context
     */
    public function __construct(
        Context $context
    ) {
        $this->framework = $context->getFramework();
        $this->encryptor = $context->getEncryptor();
        $this->eventManager = $context->getEventManager();
        $this->messageManager = $context->getMessageManager();
        $this->objectManager = $context->getObjectManager();
        $this->coreDate = $context->getCoreDate();
        $this->urlBuilder = $context->getUrlBuilder();
        $this->storeManager = $context->getStoreManager();
        $this->consoleOutputFactory = $context->getConsoleOutputFactory();
        $this->attributeHelper = $context->getAttributeHelper();
        $this->configHelper = $context->getConfigHelper();
        $this->indexerHelperFactory = $context->getIndexerHelperFactory();
        $this->jsonConfigHelper = $context->getJsonConfigHelper();
        $this->logHelper = $context->getLogHelper();
        $this->sessionHelper = $context->getSessionHelper();
        $this->adapter = $context->getAdapter();
        $this->indexModel = $context->getIndexModel();
        $this->resourceModelConfig = $context->getResourceModelConfig();
        $this->stockResolver = $context->getStockResolver();
        $this->stockIndexTableNameResolver = $context->getStockIndexTableNameResolver();
        $this->selectBuilder = $context->getSelectBuilder();
        $this->sourceCollection = $context->getSourceItemCollection();
        $this->progressHelper = $context->getProgressHelper();
        $this->changelogRepository = $context->getChangelogRepository();
        $this->prepareReservationsIndexData = $context->getPrepareReservationsIndexData();
        $this->reservationsIndexTable = $context->getReservationsIndexTable();
    }

    /**
     * @return int
     */
    public function getStoresRatio()
    {
        return $this->storesRatio;
    }

    /**
     * @param int $nbStoresTotal
     */
    public function setStoresRatio($nbStoresTotal)
    {
        $this->storesRatio = $nbStoresTotal;
    }

    /**
     * @return int
     */
    public function getAdditionalPercent(): int
    {
        return $this->additionalPercent;
    }

    /**
     * @param int $additionalPercent
     */
    public function setAdditionalPercent(int $additionalPercent)
    {
        $this->additionalPercent = $additionalPercent;
    }

    public function runBacklog()
    {

        $waitingIndex = $this->changelogRepository->getNbEntitiesWaitingForIndexers($this->type);
        $entityIds = $this->changelogRepository->getEntityIds($this->type, 'update');

        $entityIdsChunks = array_chunk($entityIds, 200, true); // true = keep index
        $nbUpdated = 0;
        $nbDeleted = 0;

        foreach ($entityIdsChunks as $entityIds) {
            $changelogIds = array_keys($entityIds);
            $entityIds = array_values($entityIds);
            if (!empty($entityIds)) {
                $this->execute($entityIds);
                $this->changelogRepository->removeIds($changelogIds);
            }
            $nbUpdated += count($changelogIds);

            // delete events
            $entityIds = $this->changelogRepository->getEntityIds($this->type, 'delete');
            $changelogIds = array_keys($entityIds);
            $entityIds = array_values($entityIds);
            if (!empty($entityIds)) {
                $this->delete($entityIds);
                $this->changelogRepository->removeIds($changelogIds);
            }
            $nbDeleted += count($changelogIds);
        }
        return [$nbUpdated, $nbDeleted, $waitingIndex];
    }

    /**
     * Execute materialization on ids entities
     * @param int[] $ids
     * @return void
     * @throws \Exception
     */
    public function execute($ids)
    {

        $storeIds = array_keys($this->storeManager->getStores());

        $datetime = $this->coreDate->date('Y-m-d H:i:s', $this->coreDate->gmtTimestamp());
        $index = $this->indexModel->loadByIndexerId($this->getType());
        $index->setIndexerId($this->getType());
        $index->setLastIndexDate($datetime);
        $index->save();

        $this->setStoresRatio(1 / (count($storeIds) > 0 ? count($storeIds) : 1));
        $this->progressHelper->startObservingProgress(true, $this->type, $this->type);

        foreach ($storeIds as $storeId) {
            $documents = $this->export($storeId, $ids);
            $this->adapter->deleteDocs($this->type, $storeId, $ids);
            $this->adapter->addDocs($documents, $this->type, false, $storeId);
        }
        $this->progressHelper->log(__("Last execution: %1 entit%2 indexed", $this->getNbEntitiesIndexed(), $this->getNbEntitiesIndexed() > 1 ? 'ies' : 'y'), true, \Wyomind\Framework\Helper\Progress::SUCCEEDED, 100);
        $this->progressHelper->stopObservingProgress();
    }

    /**
     * @return string
     */
    public function getType()
    {
        return $this->type;
    }

    /**
     * @param int $storeId
     * @param array $ids
     * @return Generator
     */
    abstract public function export($storeId, $ids = []);

    /**
     * @return int
     */
    public function getNbEntitiesIndexed(): int
    {
        return $this->nbEntitiesIndexed;
    }

    /**
     * @param int $nbEntitiesIndexed
     */
    public function setNbEntitiesIndexed(int $nbEntitiesIndexed)
    {
        $this->nbEntitiesIndexed = $nbEntitiesIndexed;
    }

    /**
     * Deletes multiple documents
     *
     * @param array $ids
     */
    public function delete($ids)
    {
        $storeIds = array_keys($this->storeManager->getStores());

        foreach ($storeIds as $storeId) {
            $this->adapter->deleteDocs($this->type, $storeId, $ids);
        }
    }

    /**
     * Get events list related to the indexer
     * Format example ['event_name' => [['indexer' => $this->type, 'action' => 'reindex']]]
     * @return array
     */
//    abstract public function getEvents();

    public function purgeBacklog()
    {
        $this->changelogRepository->removeType($this->type);
    }

    /**
     * Get dynamic config groups
     * @return array
     */
    abstract public function getDynamicConfigGroups();

    /**
     * @param string $type
     * @param string $field
     * @param string $title
     * @param int $sortOrder
     * @return array
     */
    public function addBrowseColumn($type, $field, $title, $sortOrder)
    {
        $column = [];
        if ($type == 'html') {
            $column = [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'dataType' => 'text',
                            'component' => 'Magento_Ui/js/grid/columns/column',
                            'componentType' => 'column',
                            'filter' => 'text',
                            'bodyTmpl' => 'ui/grid/cells/html',
                            'sorting' => 'asc',
                            'label' => $title,
                            'sortOrder' => $sortOrder,
                            'sortable' => false
                        ]
                    ]
                ],
                'attributes' => [
                    'class' => 'Magento\Ui\Component\Listing\Columns\Column',
                    'component' => 'Magento_Ui/js/grid/columns/column',
                    'name' => $field
                ],
                'children' => []
            ];
        } elseif ($type == 'json') {
            $column = [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'dataType' => 'text',
                            'component' => 'Magento_Ui/js/grid/columns/column',
                            'componentType' => 'column',
                            'filter' => 'text',
                            'bodyTmpl' => 'Wyomind_ElasticsearchCore/listing/browse/json',
                            'sorting' => 'asc',
                            'label' => $title,
                            'sortOrder' => $sortOrder,
                            'sortable' => false
                        ]
                    ]
                ],
                'attributes' => [
                    'class' => 'Magento\Ui\Component\Listing\Columns\Column',
                    'component' => 'Magento_Ui/js/grid/columns/column',
                    'name' => $field
                ],
                'children' => []
            ];
        } elseif ($type == 'price') {
            $column = [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'dataType' => 'text',
                            'component' => 'Magento_Ui/js/grid/columns/column',
                            'componentType' => 'column',
                            'filter' => 'textRange',
                            'sorting' => 'asc',
                            'label' => $title,
                            'sortOrder' => $sortOrder,
                            'sortable' => false
                        ]
                    ]
                ],
                'attributes' => [
                    'class' => 'Magento\Catalog\Ui\Component\Listing\Columns\Price',
                    'component' => 'Magento_Ui/js/grid/columns/column',
                    'name' => $field
                ],
                'children' => []
            ];
        } elseif ($type == 'image') {
            $column = [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'altField' => $field,
                            'add_field' => true,
                            'dataType' => 'text',
                            'component' => 'Magento_Ui/js/grid/columns/column',
                            'componentType' => 'column',
                            'bodyTmpl' => 'Wyomind_ElasticsearchCore/listing/browse/image',
                            'has_preview' => 1,
                            'label' => $title,
                            'sortOrder' => $sortOrder,
                            'sortable' => false
                        ]
                    ]
                ],
                'attributes' => [
                    'class' => 'Magento\Ui\Component\Listing\Columns\Column',
                    'name' => $field
                ],
                'children' => []
            ];
        } elseif ($type == 'url') {
            $column = [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'altField' => $field,
                            'add_field' => true,
                            'dataType' => 'text',
                            'component' => 'Magento_Ui/js/grid/columns/column',
                            'componentType' => 'column',
                            'bodyTmpl' => 'Wyomind_ElasticsearchCore/listing/browse/url',
                            'has_preview' => 1,
                            'filter' => 'text',
                            'label' => $title,
                            'sortOrder' => $sortOrder,
                            'sortable' => false
                        ]
                    ]
                ],
                'attributes' => [
                    'class' => 'Magento\Ui\Component\Listing\Columns\Column',
                    'name' => $field
                ],
                'children' => []
            ];
        }
        return $column;
    }

    /**
     * @param array $item
     * @param string $name
     * @return array
     */
    public function getBrowseActions(&$item, $name)
    {
        return [];
    }

    public function getCompatibility($storeId)
    {
        $compatibility = $this->configHelper->getCompatibility($storeId);
        return $compatibility;
    }

    /**
     * @param int $storeId
     * @return array
     */
    public function getBrowseColumns($storeId)
    {
        $columns = [];
        $attributesConfig = $this->configHelper->getEntitySearchableAttributes($this->type, $storeId);
        foreach (array_keys($attributesConfig) as $attribute) {
            $columns[$attribute] = [
                'arguments' => [
                    'data' => [
                        'config' => [
                            'dataType' => 'text',
                            'component' => 'Magento_Ui/js/grid/columns/column',
                            'componentType' => 'column',
                            'filter' => 'text',
                            'sorting' => 'asc',
                            'label' => ucfirst($attribute),
                            'sortOrder' => '20',
                            'sortable' => false
                        ]
                    ]
                ],
                'attributes' => [
                    'class' => 'Magento\Ui\Component\Listing\Columns\Column',
                    'component' => 'Magento_Ui/js/grid/columns/column',
                    'name' => $attribute,
                ],
                'children' => []
            ];
        }
        return $columns;
    }

    /**
     * @return string
     */
    public function getName()
    {
        return $this->name;
    }

    /**
     * Is a module enabled?
     * @param string $moduleName
     * @return boolean
     */
    public function moduleIsEnabled($moduleName)
    {
        return $this->framework->moduleIsEnabled($moduleName);
    }

    public function invalidate()
    {
        $index = $this->indexModel->loadByIndexerId($this->type);
        $index->setStatus(Index::INVALIDATED);
        $index->save();
    }

    /**
     * @param string $type
     * @param string|null $storeCode
     * @return array
     * @throws \Magento\Framework\Exception\InputException
     */
    public function reindex($type, $storeCode = null)
    {

        $report = [];
        $stores = $this->storeManager->getStores();
        $index = $this->indexModel->loadByIndexerId($type);
        $index->setIndexerId($type);
        $index->setUpdateMode('schedule');
        $index->setReindexed(1);
        $index->setStatus(Index::VALID);
        $datetime = $this->coreDate->date('Y-m-d H:i:s', $this->coreDate->gmtTimestamp());
        $index->setLastIndexDate($datetime);


        $storeIds = [];
        foreach ($stores as $store) {
            if ($storeCode != null && $store->getCode() != $storeCode) {
                continue;
            }
            $storeId = $store->getId();
            if ($this->configHelper->isIndexationEnabled($type, $storeId)) {
                $storeIds[] = $storeId;
            } else {
                $report[] = '<error>Store ' . $storeId . ': ' . $type . __(' indexer disabled') . '</error>';
            }
        }


        $this->progressHelper->startObservingProgress(true, $this->type, $this->type);
        //$this->_progressHelper->log(__("Starting %1 index", $this->name), true, \Wyomind\Framework\Helper\Progress::PROCESSING, 0);

        $storeCounter = 1;
        $this->setStoresRatio(1 / (count($storeIds) > 0 ? count($storeIds) : 1));

        foreach ($storeIds as $storeId) {
            $this->setAdditionalPercent((int)(($storeCounter - 1) / count($storeIds)) * 100);
            $storeCounter++;
            $documents = $this->export($storeId);
            $this->adapter->addDocs($documents, $type, true, $storeId);
//            $report[] = "\n<info>Store " . $storeId . ': ' . $type . __(' indexer enabled') . '</info>';
            $index->save();
            $this->jsonConfigHelper->saveConfig($store->getCode());
            $this->progressHelper->log(__("%1: %2 entit%3 indexed", $this->name, $this->getNbEntitiesIndexed(), $this->getNbEntitiesIndexed() > 1 ? 'ies' : 'y'), true, \Wyomind\Framework\Helper\Progress::PROCESSING, 100);
        }


        $this->progressHelper->log(__("%1: %2 entit%3 indexed", $this->name, $this->getNbEntitiesIndexed(), $this->getNbEntitiesIndexed() > 1 ? 'ies' : 'y'), true, \Wyomind\Framework\Helper\Progress::SUCCEEDED, 100);
        $this->progressHelper->stopObservingProgress();

        return $report;
    }

    /**
     * Execute partial indexation by ID
     * @param int $id
     * @return void
     * @throws \Exception
     */
    public function executeRow($id)
    {
        $this->execute([$id]);
    }

    /**
     * Deletes an unique document
     *
     * @param int $id
     */
    public function deleteRow($id)
    {
        $this->delete([$id]);
    }

    /**
     * @param null $store
     * @param bool $withBoost
     * @param null $compatibility
     * @return array
     */
    public function getSearchFields($store = null, $withBoost = false, $compatibility = null)
    {
        $fields = [];
        $prop = $this->getProperties($store, $withBoost, true);
        if ($prop) {
            foreach ($prop as $fieldName => $property) {
                if ($compatibility >= 5) {
                    if (!isset($property['copy_to'])) {
                        continue;
                    }
                } elseif ($compatibility < 6) {
                    if (!isset($property['include_in_all']) || !$property['include_in_all']) {
                        continue;
                    }
                }

                $boost = false;
                if ($withBoost && isset($property['boost'])) {
                    $boost = (int)$property['boost'];
                }

                $fields[] = $fieldName . ($boost ? "^" . $boost : '');

                if (isset($property['fields'])) {
                    foreach ($property['fields'] as $key => $field) {
                        $fields[] = $fieldName . '.' . $key . ($boost ? "^" . (in_array($key, ["prefix", "suffix"]) ? "1" : $boost) : '');
                    }
                }
            }
        }
        return $fields;
    }

    /**
     * @param mixed $store
     * @param bool $withBoost
     * @return array
     */
    public function getProperties($store = null, $withBoost = false, $search = false)
    {
        $properties = [];

        $compatibility = $this->configHelper->getCompatibility($store);
        $analyzer = $this->getLanguageAnalyzer($store);

        if ($compatibility >= 5) {
            #############  Integer attributes : visual_swatch / text_swatch / boolean / select ################
            $attributes = $this->getAttributes($store, ['int'], $search);

            foreach ($attributes as $attributeCode => $attributeInfo) {
                if (!isset($attributeInfo['an'])) {
                    continue;
                }
                $analyzerLocal = $attributeInfo['an'] == "automatic" ? "std" : ($attributeInfo['an'] == "locale" ? $analyzer : $attributeInfo['an']);
                $isSearchable = $attributeInfo['cs'] == '1';
                if ($attributeInfo['f'] != "boolean") {
                    $properties[$attributeCode . '_ids'] = ['type' => 'integer'];
                    $properties[$attributeCode] = ['type' => 'text'];
                    $properties[$attributeCode]['analyzer'] = $analyzerLocal;
                } else {
                    $properties[$attributeCode] = ['type' => 'integer'];
                }
                if ($isSearchable) {
                    $properties[$attributeCode]['copy_to'] = 'all';
                    if ($attributeInfo['pr'] > 0) {
                        $properties[$attributeCode]['fields']['prefix'] = [
                            'type' => 'text',
                            'analyzer' => 'text_prefix' . $attributeInfo['pr'],
                            'search_analyzer' => $analyzerLocal
                        ];
                    }
                    if ($attributeInfo['su'] > 0) {
                        $properties[$attributeCode]['fields']['suffix'] = [
                            'type' => 'text',
                            'analyzer' => 'text_suffix' . $attributeInfo['su'],
                            'search_analyzer' => $analyzerLocal
                        ];
                    }
                }
                if ($withBoost) {
                    $boost = (int)$attributeInfo['bo'];
                    if ($boost > 1) {
                        $properties[$attributeCode]['boost'] = $boost;
                    }
                }
                if (isset($attributeInfo['fielddata']) && $attributeInfo['fielddata'] == 1) {
                    $properties[$attributeCode]['fielddata'] = true;
                }
            }


            #############  Text attributes : text / textarea / multiselect ################
            $attributes = $this->getAttributes($store, ['varchar', 'text', 'static'], $search);

            foreach ($attributes as $attributeCode => $attributeInfo) {
                if (!isset($attributeInfo['an'])) {
                    continue;
                }
                $analyzerLocal = $attributeInfo['an'] == "automatic" ? "std" : ($attributeInfo['an'] == "locale" ? $analyzer : $attributeInfo['an']);
                //$analyzerLocal = (in_array($attributeCode, ['name', 'sku', 'manufacturer'])) ? "std" : $analyzerLocal;
                $isSearchable = $attributeInfo['cs'] == '1';

                if (in_array($attributeInfo['f'], ["multiselect", "select"])) {
                    $properties[$attributeCode . '_ids'] = ['type' => 'integer'];
                    $properties[$attributeCode]['index'] = false;
                }

                $properties[$attributeCode]['type'] = 'text';
                $properties[$attributeCode]['analyzer'] = $analyzerLocal; // std
                $properties[$attributeCode]['index'] = $isSearchable;
                if ($isSearchable) {
                    $properties[$attributeCode]['copy_to'] = 'all';
                    if ($attributeInfo['pr'] > 0) {
                        $properties[$attributeCode]['fields']['prefix'] = [
                            'type' => 'text',
                            'index' => $isSearchable,
                            'analyzer' => 'text_prefix' . $attributeInfo['pr'],
                            'search_analyzer' => $analyzerLocal
                        ];
                    }
                    if ($attributeInfo['su'] > 0) {
                        $properties[$attributeCode]['fields']['suffix'] = [
                            'type' => 'text',
                            'index' => $isSearchable,
                            'analyzer' => 'text_suffix' . $attributeInfo['su'],
                            'search_analyzer' => $analyzerLocal
                        ];
                    }
                }
                if ($withBoost) {
                    $boost = (int)$attributeInfo['bo'];
                    if ($boost > 1) {
                        $properties[$attributeCode]['boost'] = $boost;
                    }
                }

                if (isset($attributeInfo['fielddata']) && $attributeInfo['fielddata'] == 1) {
                    $properties[$attributeCode]['fielddata'] = true;
                }
            }


            #############  Datetime attributes : date ################
            $attributes = $this->getAttributes($store, ['datetime'], $search);

            foreach ($attributes as $attributeCode => $attributeInfo) {
                if (!isset($attributeInfo['cs'])) {
                    continue;
                }
                $isSearchable = $attributeInfo['cs'] == '1';
                $properties[$attributeCode]['type'] = 'date';
                $properties[$attributeCode]['index'] = $isSearchable;
                if ($isSearchable) {
                    $properties[$attributeCode]['copy_to'] = 'all';
                }
                if ($withBoost) {
                    $boost = (int)$attributeInfo['bo'];
                    if ($boost > 1) {
                        $properties[$attributeCode]['boost'] = $boost;
                    }
                }

                if (isset($attributeInfo['fielddata']) && $attributeInfo['fielddata'] == 1) {
                    //$properties[$attributeCode]['fielddata'] = true;
                }
            }

            #############  Decimal attributes : price / text / weight ################
            $attributes = $this->getAttributes($store, ['decimal'], $search);

            foreach ($attributes as $attributeCode => $attributeInfo) {
                if (!isset($attributeInfo['cs'])) {
                    continue;
                }
                $isSearchable = $attributeInfo['cs'] == '1';
                $properties[$attributeCode]['type'] = 'float';
                $properties[$attributeCode]['index'] = $isSearchable;
                if ($isSearchable) {
                    $properties[$attributeCode]['copy_to'] = 'all';
                }
                if ($withBoost) {
                    $boost = isset($attributeInfo['bo']) ? (int)$attributeInfo['bo'] : 0;
                    if ($boost > 1) {
                        $properties[$attributeCode]['boost'] = $boost;
                    }
                }

                if (isset($attributeInfo['fielddata']) && $attributeInfo['fielddata'] == 1) {
                    $properties[$attributeCode]['fielddata'] = true;
                }
            }
        } elseif ($compatibility < 6) {
            #############  Integer attributes : visual_swatch / text_swatch / boolean / select ################
            $attributes = $this->getAttributes($store, ['int'], $search);

            foreach ($attributes as $attributeCode => $attributeInfo) {
                if (!isset($attributeInfo['an'])) {
                    continue;
                }
                $analyzerLocal = $attributeInfo['an'] == "automatic" ? "std" : ($attributeInfo['an'] == "locale" ? $analyzer : $attributeInfo['an']);
                $isSearchable = $attributeInfo['cs'] == '1';
                if ($attributeInfo['f'] != "boolean") {
                    $properties[$attributeCode . '_ids'] = ['type' => 'integer'];
                    $properties[$attributeCode] = ['type' => 'string'];
                    $properties[$attributeCode]['analyzer'] = $analyzerLocal;
                } else {
                    $properties[$attributeCode] = ['type' => 'integer'];
                }
                if ($isSearchable) {
                    $properties[$attributeCode]['include_in_all'] = true;
                    if ($attributeInfo['pr'] > 0) {
                        $properties[$attributeCode]['fields']['prefix'] = [
                            'type' => 'string',
                            'analyzer' => 'text_prefix' . $attributeInfo['pr'],
                            'search_analyzer' => $analyzerLocal
                        ];
                    }
                    if ($attributeInfo['su'] > 0) {
                        $properties[$attributeCode]['fields']['suffix'] = [
                            'type' => 'string',
                            'analyzer' => 'text_suffix' . $attributeInfo['su'],
                            'search_analyzer' => $analyzerLocal
                        ];
                    }
                }
                if ($withBoost) {
                    $boost = (int)$attributeInfo['bo'];
                    if ($boost > 1) {
                        $properties[$attributeCode]['boost'] = $boost;
                    }
                }
            }

            #############  Text attributes : text / textarea / multiselect ################
            $attributes = $this->getAttributes($store, ['varchar', 'text', 'static'], $search);

            foreach ($attributes as $attributeCode => $attributeInfo) {
                if (!isset($attributeInfo['an'])) {
                    continue;
                }
                $analyzerLocal = $attributeInfo['an'] == "automatic" ? "std" : ($attributeInfo['an'] == "locale" ? $analyzer : $attributeInfo['an']);
                $isSearchable = $attributeInfo['cs'] == '1';

                if (in_array($attributeInfo['f'], ["multiselect", "select"])) {
                    $properties[$attributeCode . '_ids'] = ['type' => 'integer'];
                    $properties[$attributeCode]['index'] = false;
                }

                $properties[$attributeCode]['type'] = 'string';
                $properties[$attributeCode]['analyzer'] = $analyzerLocal; // std
                $properties[$attributeCode]['index'] = $isSearchable ? 'analyzed' : 'not_analyzed';
                if ($isSearchable) {
                    $properties[$attributeCode]['include_in_all'] = true;
                    if ($attributeInfo['pr'] > 0) {
                        $properties[$attributeCode]['fields']['prefix'] = [
                            'type' => 'string',
                            'index' => $isSearchable ? 'analyzed' : 'not_analyzed',
                            'analyzer' => 'text_prefix' . $attributeInfo['pr'],
                            'search_analyzer' => $analyzerLocal
                        ];
                    }
                    if ($attributeInfo['su'] > 0) {
                        $properties[$attributeCode]['fields']['suffix'] = [
                            'type' => 'string',
                            'index' => $isSearchable ? 'analyzed' : 'not_analyzed',
                            'analyzer' => 'text_suffix' . $attributeInfo['su'],
                            'search_analyzer' => $analyzerLocal
                        ];
                    }
                }
                if ($withBoost) {
                    $boost = (int)$attributeInfo['bo'];
                    if ($boost > 1) {
                        $properties[$attributeCode]['boost'] = $boost;
                    }
                }
            }

            #############  Datetime attributes : date ################
            $attributes = $this->getAttributes($store, ['datetime'], $search);

            foreach ($attributes as $attributeCode => $attributeInfo) {
                if (!isset($attributeInfo['cs'])) {
                    continue;
                }
                $isSearchable = $attributeInfo['cs'] == '1';
                $properties[$attributeCode]['type'] = 'date';
                $properties[$attributeCode]['ignore_malformed'] = true;
                $properties[$attributeCode]['index'] = $isSearchable ? 'analyzed' : 'not_analyzed';
                if ($isSearchable) {
                    $properties[$attributeCode]['include_in_all'] = true;
                }
                if ($withBoost) {
                    $boost = (int)$attributeInfo['bo'];
                    if ($boost > 1) {
                        $properties[$attributeCode]['boost'] = $boost;
                    }
                }
            }
            #############  Decimal attributes : price / text / weight ################
            $attributes = $this->getAttributes($store, ['decimal'], $search);

            foreach ($attributes as $attributeCode => $attributeInfo) {
                if (!isset($attributeInfo['cs'])) {
                    continue;
                }
                $isSearchable = $attributeInfo['cs'] == '1';
                $properties[$attributeCode]['type'] = 'float';
                $properties[$attributeCode]['index'] = $isSearchable ? 'analyzed' : 'not_analyzed';
                if ($isSearchable) {
                    $properties[$attributeCode]['include_in_all'] = true;
                }
                if ($withBoost) {
                    $boost = (int)$attributeInfo['bo'];
                    if ($boost > 1) {
                        $properties[$attributeCode]['boost'] = $boost;
                    }
                }
            }
        }

        $this->eventManager->dispatch('wyomind_elasticsearchcore_abstract_' . $this->type . '_index_properties', [
            'indexer' => $this,
            'store' => $store,
            'properties' => $properties,
        ]);
        return $properties;
    }

    /**
     * @param mixed $store
     * @return string
     */
    public function getLanguageAnalyzer($store = null)
    {
        $language = $this->getLanguage($store); // use built-in language analyzer if possible

        return $language ?: 'std';
    }

    /**
     * Returns store language if handled
     *
     * @param mixed $store
     * @return string|false
     */
    protected function getLanguage($store = null)
    {
        $language = strtolower($this->configHelper->getLanguage($store));

        if (!in_array($language, self::LANGUAGES)) {
            // try with potential first string
            $parts = explode(' ', $language);
            $language = $parts[0];
            if (!in_array($language, self::LANGUAGES)) {
                // language not present by default
                $language = false;
            }
        }

        return $language;
    }

    /**
     * @param $store
     * @param null $backendType
     * @param bool $search
     * @return array
     * @throws \Magento\Framework\Exception\InputException
     */
    public function getAttributes($store, $backendType = null, $search = false)
    {

        if ($search) {
            $attributes = $this->getSearchableAttributes($store, $backendType);
        } else {
            $attributes = $this->getIndexableAttributes($store, $backendType);
        }

        $attributesToRetrieve = [];

        foreach ($attributes as $key => $attribute) {
            if (!isset($attribute['analyzer'])) {
                $attributes[$key]['analyzer'] = 'automatic';
            }
            if (!isset($attribute['cs'])) {
                $attributes[$key]['cs'] = false;
            }
            if (!isset($attribute['f'])) {
                $attributesToRetrieve[] = $key;
            }
        }

        if (count($attributesToRetrieve)) {
            /** @var \Magento\Framework\Api\SearchCriteriaBuilder $searchCriteriaBuilder */
            $searchCriteriaBuilder = $this->objectManager->get('Magento\Framework\Api\SearchCriteriaBuilder');
            /** @var \Magento\Eav\Api\AttributeRepositoryInterface $attributeRepository */
            $attributeRepository = $this->objectManager->get('Magento\Eav\Api\AttributeRepositoryInterface');
            $typeCode = ProductAttributeInterface::ENTITY_TYPE_CODE;
            $searchCriteria = $searchCriteriaBuilder
                ->addSortOrder(new SortOrder(['direction' => 'asc', 'field' => 'frontend_input']))
                ->addFilter('attribute_code', $attributesToRetrieve, 'in')
                ->create();
            $attributeList = $attributeRepository->getList($typeCode, $searchCriteria)->getItems();

            foreach ($attributeList as $attribute) {
                if ($backendType !== null && in_array($attribute->getBackendType(), $backendType) || $backendType === null) {
                    $attributes[$attribute->getAttributeCode()]['b'] = $attribute->getBackendType();
                    $attributes[$attribute->getAttributeCode()]['boost'] = 1;
                    $frontendInput = $attribute->getFrontendInput();
                    if ($frontendInput == "gallery") {
                        $frontendInput = "media_image";
                    }
                    $attributes[$attribute->getAttributeCode()]['f'] = $frontendInput;
                }
            }
        }

        foreach ($attributes as $key => $attribute) {
            if (!isset($attribute['f'])) {
                unset($attributes[$key]);
            }
        }

        return $attributes;
    }

    protected function getSearchableAttributes($store, $backendType = null)
    {
        $searchableAttributes = [];
        $atts = $this->configHelper->getEntitySearchableAttributes($this->type, $store);
        if ($atts) {
            foreach ($atts as $attributeCode => $attributeInfo) {
                if ($attributeInfo['cs'] ?? '0' === '1') {
                    $searchableAttributes[$attributeCode] = $attributeInfo;
                }
            }
        }


        if ($backendType !== null) {
            $backendType = (array)$backendType;
            $attributes = [];
            foreach ($searchableAttributes as $attributeCode => $attributeInfo) {
                if (in_array($attributeInfo['b'], $backendType)) {
                    $attributes[$attributeCode] = $attributeInfo;
                }
            }

            return $attributes;
        }
        return $searchableAttributes;
    }

    public function getIndexableAttributes($store, $backendType = null)
    {

        $indexableAttributes = [];
        $atts = $this->configHelper->getEntitySearchableAttributes($this->type, $store);
        if ($atts) {
            foreach ($atts as $attributeCode => $attributeInfo) {
                if ($attributeInfo['ci'] ?? '0' === '1') {
                    $indexableAttributes[$attributeCode] = $attributeInfo;
                }
            }
        }
        if ($backendType !== null) {
            $backendType = (array)$backendType;
            $attributes = [];
            foreach ($indexableAttributes as $attributeCode => $attributeInfo) {
                if (in_array($attributeInfo['b'], $backendType)) {
                    $attributes[$attributeCode] = $attributeInfo;
                }
            }
            $indexableAttributes = $attributes;
        }
        return $indexableAttributes;
    }

    /**
     * @param string $message
     */
    public function handleLog($message)
    {
        $this->logHelper->log(strip_tags($message));

        if (php_sapi_name() === 'cli') {
            $this->consoleOutputFactory->create()->writeln($message);
        }
    }

    public function handleError($message)
    {
        $this->logHelper->log(strip_tags($message));

        if (php_sapi_name() === 'cli') {
            $this->consoleOutputFactory->create()->writeln($message);
            throw new \Magento\Framework\Exception\LocalizedException(__($message));
        }
    }

    /**
     * Get reindex event observer ID parameter
     * @param \Magento\Framework\Event\Observer $observer
     * @return string
     */
    public function getObserverId($observer)
    {
        return $observer->getId();
    }

    public function getUpdatedAt()
    {
        return $this->updatedAt;
    }

    public function getLastIndexDate()
    {
        return $this->lastIndexDate;
    }

    public function setLastIndexDate($lastIndexDate)
    {
        $this->lastIndexDate = $lastIndexDate;
    }

    public function getReindexed()
    {
        return $this->reindexed;
    }

    public function setReindexed($reindexed)
    {
        $this->reindexed = $reindexed;
    }


    public function getStatus()
    {
        $index = $this->indexModel->loadByIndexerId($this->type);
        return $index->getStatus();
    }

    public function getUpdateMode()
    {
        return $this->updateMode;
    }

    public function getComment()
    {
        return $this->comment;
    }
}
