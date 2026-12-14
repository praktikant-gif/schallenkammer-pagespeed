<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Framework\EntityManager\EventManager;
use Magento\Framework\Module\Dir\Reader;
use Magento\Framework\ObjectManagerInterface;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Model\StoreManagerInterface;
use Wyomind\ElasticsearchCore\Model\Index;
use Wyomind\ElasticsearchCore\Model\IndexFactory;

/**
 * Class Indexer
 * @package Wyomind\ElasticsearchCore\Helper
 * 
 */
class Indexer
{
    /**
     *
     */
    const UPDATE_MODE_ON_SAVE = 0;
    /**
     *
     */
    const UPDATE_MODE_BY_SCHEDULE = 1;
    /**
     *
     */
    const ACTIVE = 1;
    /**
     *
     */
    const UNACTIVE = 0;
    /**
     * @var array
     */
    public $classList = [];
    /**
     * @var Reader
     */
    protected $_directoryReader = null;
    /**
     * @var ObjectManagerInterface
     */
    protected $objectManager = null;
    /**
     * @var StoreManagerInterface
     */
    protected $_storeManager = null;
    /**
     * @var IndexFactory
     */
    protected $_indexModelFactory = null;
    /**
     * @var Config|null
     */
    protected $_configHelper = null;
    /**
     * @var EventManager
     */
    protected $eventManager;

    /**
     * Class constructor
     * @param Reader $directoryReader
     * @param ObjectManagerInterface $objectManager
     * @param StoreManagerInterface $storeManager
     * @param IndexFactory $indexModelFactory
     * @param EventManager $eventManager
     * @param Config $configHelper
     */
    public function __construct(
        Reader $directoryReader,
        ObjectManagerInterface $objectManager,
        StoreManagerInterface $storeManager,
        IndexFactory $indexModelFactory,
        EventManager $eventManager,
        Config $configHelper
    ) {
    
        $this->_directoryReader = $directoryReader;
        $this->objectManager = $objectManager;
        $this->_storeManager = $storeManager;
        $this->_indexModelFactory = $indexModelFactory;
        $this->_configHelper = $configHelper;
        $this->eventManager = $eventManager;
    }

    /**
     * Get one specific indexer
     * @param string $type
     * @return object
     */
    public function getIndexer($type)
    {
        $indexers = $this->getAllIndexers();

        return array_key_exists($type, $indexers) ? $indexers[$type] : null;
    }

    /**
     * Get the list of all indexers
     * @return array
     */
    public function getAllIndexers()
    {
        $indexers = [];
        $classList = $this->getClassList();

        foreach ($classList as $class) {
            $className = pathinfo($class, PATHINFO_FILENAME);
            $path = '\Wyomind\ElasticsearchCore\Model\Indexer\\' . $className;
            $model = $this->objectManager->get($path);

            /** @var Index $index */
            $index = $this->_indexModelFactory->create()->loadByIndexerId($model->type);
            if ($index->getLastIndexDate() !== "0000-00-00 00:00:00") {
                $model->setLastIndexDate($index->getLastIndexDate());
            }

            $model->setReindexed($index->getReindexed());

            $indexers[$model->type] = $model;
        }
        return $indexers;
    }

    /**
     * Indexer classes list
     * @return array
     */
    public function getClassList()
    {
        if (count($this->classList) == 0) {
            $controllerModule = 'Wyomind_ElasticsearchCore';
            $directory = $this->_directoryReader->getModuleDir('', $controllerModule) . '/Model/Indexer';
            $this->classList = array_diff(scandir($directory), ['..', '.', 'AbstractIndexer.php', 'Context.php', 'Generic.php']);
            $this->eventManager->dispatch("elasticsearchcore_getclasslist_after", ["helper" => $this]);
        }
        return $this->classList;
    }

    /**
     * @return array|mixed
     */
    public function getFirstIndice()
    {
        $indexers = $this->getAllIndexers();
        foreach ($indexers as $indexer) {
            $indices = $this->getIndices($indexer->getType());
            if (count($indices) > 0) {
                return $indices[0];
            }
        }

        return [
            'type' => null,
            'indice' => null,
            'storeCode' => null,
            'storeId' => null
        ];
    }

    /**
     * @param string $type
     * @return array
     */
    public function getIndices($type)
    {
        $indices = [];
        /** @var StoreInterface $store */
        foreach ($this->_storeManager->getStores() as $store) {
            $active = $this->_configHelper->isIndexationEnabled($type, $store->getStoreId());
            if (!$active) {
                continue;
            }
            $storeCode = $store->getCode();
            $prefix = $this->_configHelper->getIndexPrefix($store->getStoreId());
            $indices[] = [
                'type' => $type,
                'indice' => strtolower($prefix . $storeCode . '_' . $type),
                'storeCode' => $storeCode,
                'storeId' => $store->getId()
            ];
        }

        return $indices;
    }

    /**
     * Get the list of indexers types
     * @return array
     */
    public function getTypes()
    {
        $types = [];
        $classList = $this->getClassList();

        foreach ($classList as $class) {
            $className = pathinfo($class, PATHINFO_FILENAME);
            $path = '\Wyomind\ElasticsearchCore\Model\Indexer\\' . $className;
            $model = $this->objectManager->get($path);
            $types[$model->type] = $model->type;
        }

        return $types;
    }

    /**
     * Build the Index Settings section in system.xml according to the indexer list
     * @return array
     */
    public function getDynamicTypes()
    {
        $section = [];
        $dynamicGroups = [];
        $indexers = $this->getAllIndexers();

        foreach ($indexers as $indexer) {
            $dynamicGroups += $indexer->getDynamicConfigGroups();
        }

        if (!empty($dynamicGroups)) {
            $section = [
                'id' => 'types',
                'translate' => 'label',
                'showInDefault' => '1',
                'showInWebsite' => '0',
                'showInStore' => '1',
                'sortOrder' => '200',
                'label' => 'Entities Settings',
                'children' => $dynamicGroups,
                '_elementType' => 'group',
                'path' => 'wyomind_elasticsearchcore'
            ];
        }

        return $section;
    }

    /**
     * Get the dynamic list of events that are defined in events.xml
     * @return array
     */
    public function getEventsList()
    {
        $dynamicEvents = [];
        $indexers = $this->getAllIndexers();

        foreach ($indexers as $indexer) {
            $dynamicEvents = array_merge_recursive($dynamicEvents, $indexer->getEvents());
        }

        return $dynamicEvents;
    }
}
