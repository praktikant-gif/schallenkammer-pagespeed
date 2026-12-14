<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Ui\DataProvider\Listing;

use Magento\Framework\Api\Filter;
use Magento\Store\Model\StoreManagerInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use Wyomind\ElasticsearchCore\Elasticsearch\ClientBuilder;
use Wyomind\ElasticsearchCore\Helper\Config;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Model\ChangelogRepositoryFactory;
use Wyomind\ElasticsearchCore\Model\ResourceModel\Index\Collection;
/**
 * Class Indexes
 * @package Wyomind\ElasticsearchCore\Ui\DataProvider\Listing
 */
class Indexes extends AbstractDataProvider
{
    /**
     * @var Collection
     */
    //protected $collection;
    /**
     * @var integer
     */
    protected $_size = 20;
    /**
     * @var integer
     */
    protected $_offset = 1;
    /**
     * @var array
     */
    protected $_likeFilters = [];
    /**
     * @var array
     */
    protected $_rangeFilters = [];
    /**
     * @var string
     */
    protected $_sortField = 'indexer_id';
    /**
     * @var string
     */
    protected $_sortDir = 'asc';
    public $_indexerHelper = null;
    public $_clientBuilder;
    public $_storeManager = null;
    public $_configHelper = null;
    /**
     * @var ChangelogRepositoryFactory
     */
    protected $changelogRepositoryFactory;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        $name,
        $primaryFieldName,
        $requestFieldName,
        /** @delegation off */
        ChangelogRepositoryFactory $changelogRepositoryFactory,
        array $meta = [],
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->changelogRepositoryFactory = $changelogRepositoryFactory;
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }
    /**
     * @return array
     */
    public function getData()
    {
        $indexers = $this->_indexerHelper->getAllIndexers();
        $changelogRepository = $this->changelogRepositoryFactory->create();
        $data = [];
        foreach ($indexers as $indexer) {
            $type = $indexer->getType();
            $tmp = ['id' => $type, 'indexer_id' => $type, 'updated_at' => $indexer->getUpdatedAt(), 'last_index_date' => $indexer->getLastIndexDate(), 'update_mode' => $indexer->getUpdateMode(), 'reindexed' => $indexer->getReindexed(), 'comment' => '', 'schedule_status' => 0, 'status' => $indexer->getStatus()];
            $indices = [];
            foreach ($this->_storeManager->getStores() as $store) {
                $storeCode = $store->getCode();
                $storeId = $store->getStoreId();
                $prefix = $this->_configHelper->getIndexPrefix($storeId);
                $hosts = $this->_configHelper->getServers($storeId);
                array_walk($hosts, function (&$host) {
                    $host = trim($host, '/');
                });
                $indices[] = strtolower($prefix . $storeCode . "_" . $type . "_*");
            }
            $client = $this->_clientBuilder->create()->setHosts($hosts)->build();
            $stats = $client->indices()->stats(['index' => implode(',', $indices), 'metric' => ['docs', 'store'], 'client' => ['verify' => false]]);
            $mappings = $client->indices()->getMapping(['index' => implode(',', $indices)]);
            $tmp['comment'] = "<div class='elc-info'>" . $indexer->getComment();
            $tmp['comment'] .= '&nbsp;&nbsp;&nbsp;&nbsp;<a href="#" class="elc-more-info active">' . __('More information') . '</a><a href="#" class="elc-less-info">' . __("Less information") . '</a><ul class="indices-details"><br/>';
            foreach ($this->_storeManager->getStores() as $store) {
                $storeCode = strtolower($store->getCode());
                $storeId = $store->getStoreId();
                $active = $this->_configHelper->isIndexationEnabled($type, $storeId);
                $prefix = $this->_configHelper->getIndexPrefix($storeId);
                $indice = strtolower($prefix . $storeCode . '_' . $type);
                $stat = [];
                if (array_key_exists($indice . '_idx1', $stats['indices'])) {
                    $stat = $stats['indices'][$indice . '_idx1'];
                } elseif (array_key_exists($indice . '_idx2', $stats['indices'])) {
                    $stat = $stats['indices'][$indice . '_idx2'];
                }
                $tmp['comment'] .= '<li class="" style="' . (!$active ? "color:lightgrey" : "") . '" title="' . (!$active ? 'This indexer is disabled' : '') . '">';
                $tmp['comment'] .= '<b><i>' . $indice . '</i></b>';
                if (!empty($stat)) {
                    $tmp['comment'] .= '<dd>' . $stat['total']['docs']['count'] . ' document' . ($stat['total']['docs']['count'] > 1 ? 's' : '') . '</dd>';
                    $tmp['comment'] .= '<dd>' . number_format($stat['total']['store']['size_in_bytes'] / 1024, 2, ',', ' ') . ' kB</dd>';
                } else {
                    $tmp['comment'] .= '<dd class="error">' . __('Not indexed') . '</dd>';
                }
                $mapping = null;
                if (array_key_exists($indice . '_idx1', $mappings)) {
                    if (isset($mappings[$indice . '_idx1']['mappings']['properties'])) {
                        $mapping = $mappings[$indice . '_idx1']['mappings']['properties'];
                    } elseif (isset($mappings[$indice . '_idx1']['mappings'][$type]['properties'])) {
                        $mapping = $mappings[$indice . '_idx1']['mappings'][$type]['properties'];
                    }
                } elseif (array_key_exists($indice . '_idx2', $mappings)) {
                    if (isset($mappings[$indice . '_idx2']['mappings']['properties'])) {
                        $mapping = $mappings[$indice . '_idx2']['mappings']['properties'];
                    } elseif (isset($mappings[$indice . '_idx2']['mappings'][$type]['properties'])) {
                        $mapping = $mappings[$indice . '_idx2']['mappings'][$type]['properties'];
                    }
                }
                if (isset($mapping)) {
                    $tmp['comment'] .= '<dd><a href="#" class="elc-mapping" mapping-data=\'' . json_encode($mapping) . '\'>View Mapping</a></dd>';
                }
                $tmp['comment'] .= '</li>';
            }
            $tmp['comment'] .= '</ul></div>';
            $tmp['schedule_status'] = $changelogRepository->getNbEntities($tmp['indexer_id']);
            $tmp['schedule_status_update'] = $changelogRepository->getNbEntities($tmp['indexer_id'], 'update');
            $tmp['schedule_status_delete'] = $changelogRepository->getNbEntities($tmp['indexer_id'], 'delete');
            $tmp['schedule_status_waiting'] = $changelogRepository->getNbEntitiesWaitingForIndexers($tmp['indexer_id']);
            $data[] = $tmp;
        }
        $totalRecords = count($data);
        // sorting
        $sortField = $this->_sortField;
        $sortDir = $this->_sortDir;
        usort($data, function ($a, $b) use($sortField, $sortDir) {
            if ($sortDir == 'asc') {
                return $a[$sortField] > $b[$sortField] ? 1 : -1;
            } else {
                return $a[$sortField] < $b[$sortField] ? -1 : 1;
            }
        });
        // filters
        foreach ($this->_likeFilters as $column => $value) {
            $data = array_filter($data, function ($item) use($column, $value) {
                return stripos($item[$column], $value) !== false;
            });
        }
        // pagination
        $data = array_slice($data, ($this->_offset - 1) * $this->_size, $this->_size);
        return ['totalRecords' => $totalRecords, 'items' => $data];
    }
    /**
     * Add filters to the collection
     * @param Filter $filter
     */
    public function addFilter(Filter $filter)
    {
        if ($filter->getConditionType() == 'like') {
            $this->_likeFilters[$filter->getField()] = substr($filter->getValue(), 1, -1);
        } elseif ($filter->getConditionType() == 'eq') {
            $this->_likeFilters[$filter->getField()] = $filter->getValue();
        } elseif ($filter->getConditionType() == 'gteq') {
            $this->_rangeFilters[$filter->getField()]['from'] = $filter->getValue();
        } elseif ($filter->getConditionType() == 'lteq') {
            $this->_rangeFilters[$filter->getField()]['to'] = $filter->getValue();
        }
    }
    /**
     * Set the order of the collection
     * @param $field
     * @param $direction
     */
    public function addOrder($field, $direction)
    {
        $this->_sortField = $field;
        $this->_sortDir = strtolower($direction);
    }
    /**
     * Set the limit of the collection
     * @param $offset
     * @param $size
     */
    public function setLimit($offset, $size)
    {
        $this->_size = $size;
        $this->_offset = $offset;
    }
}