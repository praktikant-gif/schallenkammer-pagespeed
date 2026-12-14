<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Ui\DataProvider\Listing;

use Magento\Framework\Api\Filter;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;
use Wyomind\ElasticsearchCore\Helper\Autocomplete\Config;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\Session;
use Wyomind\ElasticsearchCore\Model\Client;
/**
 * Class Browse
 * @package Wyomind\ElasticsearchCore\Ui\DataProvider\Listing
 */
class Browse extends AbstractDataProvider
{
    /**
     * @var int
     */
    protected $_size = 20;
    /**
     * @var int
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
    protected $_sortField = 'id';
    /**
     * @var string
     */
    protected $_sortDir = 'asc';
    public $_indexerHelper = null;
    public $_sessionHelper = null;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        $name,
        $primaryFieldName,
        $requestFieldName,
        /** @delegation off */
        array $meta = [],
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
    }
    /**
     * @param int $offset
     * @param int $size
     */
    public function setLimit($offset, $size)
    {
        $this->_size = $size;
        $this->_offset = $offset;
    }
    /**
     * @return array
     */
    public function getData()
    {
        list($type, $indice, $store, $storeId) = $this->_sessionHelper->getBrowseData();
        if ($indice == null) {
            return ['totalRecords' => 0, 'items' => []];
        }
        $query = [];
        foreach ($this->_likeFilters as $field => $value) {
            $query['bool']['must'][] = ['match' => [$field => $value]];
        }
        foreach ($this->_rangeFilters as $field => $fromTo) {
            $query['bool']['filter'][] = ['range' => [$field => $fromTo]];
        }
        $params = ['body' => ['from' => ($this->_offset - 1) * $this->_size, 'size' => $this->_size, 'query' => $query]];
        if (!isset($query['bool']['filter'])) {
            $params['body']['sort'] = [$this->_sortField => $this->_sortDir];
        }
        try {
            $config = new Config($store);
            if (!$config->getData()) {
                throw new \Exception('Could not find config');
            }
            $client = new Client($config);
            $client->init($store);
            $params['from_admin'] = true;
            $info = $client->info();
            $serverVersion = $info['version']['number'];
            if (empty($params['body']['query'])) {
                // ES 5.x
                $query = new \stdClass();
                $params['body']['query'] = ['match_all' => $query];
                // ES 2.x
                if (version_compare($serverVersion, '5.0.0') < 0) {
                    unset($params['body']['query']);
                }
            }
            $response = $client->query($indice, $type, $params);
            $docs = [];
            foreach ($response['hits']['hits'] as $doc) {
                $docs[] = $doc['_source'];
            }
            $count = $response['hits']['total'];
            if (version_compare($serverVersion, '7.0.0') < 0) {
                $count = $response['hits']['total'];
            } else {
                $count = $response['hits']['total']['value'];
            }
            $result = ['count' => $count, 'docs' => $docs];
        } catch (\Exception $e) {
            return ['totalRecords' => 0, 'items' => []];
        }
        $return = ['totalRecords' => $result['count'], 'items' => array_values($result['docs'])];
        return $return;
    }
    /**
     * @param Filter $filter
     */
    public function addFilter(Filter $filter)
    {
        if ($filter->getConditionType() == 'like') {
            $this->_likeFilters[$filter->getField()] = substr($filter->getValue(), 1, -1);
        } elseif ($filter->getConditionType() == 'eq') {
            $this->_likeFilters[$filter->getField()] = $filter->getValue();
        } elseif ($filter->getConditionType() == 'finset') {
            $this->_likeFilters[$filter->getField() . '_ids'] = $filter->getValue();
        } elseif ($filter->getConditionType() == 'gteq') {
            $this->_rangeFilters[$filter->getField()]['from'] = $filter->getValue();
        } elseif ($filter->getConditionType() == 'lteq') {
            $this->_rangeFilters[$filter->getField()]['to'] = $filter->getValue();
        }
    }
    /**
     * @param string $field
     * @param string $direction
     */
    public function addOrder($field, $direction)
    {
        $this->_sortField = $field;
        $this->_sortDir = strtolower($direction);
    }
    ############################################################################
    /**
     * @param array|string $field
     * @param null $alias
     */
    public function addField($field, $alias = null)
    {
    }
    /**
     * @return int|void
     */
    public function count()
    {
    }
    /**
     * @return SearchResultInterface|void
     */
    public function getSearchResult()
    {
    }
    /**
     * @param null|string $field
     * @param bool $isAlias
     */
    public function removeField($field, $isAlias = false)
    {
    }
    /**
     *
     */
    public function removeAllFields()
    {
    }
}