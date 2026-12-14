<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Helper;

use Monolog\Formatter\LineFormatter;
use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Wyomind\ElasticsearchCore\Helper\Autocomplete\Config as AutocompleteConfig;
use Wyomind\ElasticsearchCore\Model\Client;

/**
 * Class Requester
 * @package Wyomind\ElasticsearchCore\Helper
 * 
 */
class Requester
{

    /**
     * @var int
     */
    public $_compatibility = 6;
    /**
     * @var Config
     */
    public $_config = null;
    /**
     * @var array
     */
    public $_synonyms = [];
    /**
     * @var null|Synonyms
     */
    public $_synonymsHelper = null;
    /**
     * @var Client
     */
    protected $_client;
    /**
     * @var string
     */
    protected $_index = '';
    /**
     * @var arrayg
     */
    protected $_priceFilterValues = [];
    /**
     * attribute to remove from the results (because not useful)
     */
    protected $_attributeToRemove = ['name_suggester', 'sku_suggester', 'url_key', 'status', 'product_weight', 'options_container'];
    /**
     * @var array
     */
    protected $_attributeOptions = [];
    /**
     * @var Logger
     */
    protected $_logger = null;
    /**
     * @var \Wyomind\ElasticsearchCore\Helper\Data
     */
    protected $dataHelper;
    /**
     * @var Cache\AbstractCache
     */
    protected $_cache = null;
    /**
     * @var bool
     */
    private $htmlMode = false;
    /**
     * @var bool
     */
    private $_logEnabled = false;
    /**
     * @var int
     */
    private $_customerGroupId = 0;
    /**
     * @var bool
     */
    private $displayOutofstockProducts = true;

    /**
     * @var bool
     */
    private $useCategoryUrl = false;

    /**
     * @var bool
     */
    private $debug = false;

    /**
     * @var bool
     */
    private $skipConfigurableChildRelation = false;
    /**
     * @var null
     */
    private $bucketsToBuild = null;

    private $productSearchField = null;

    public $uniqueId = 0;

    /**
     * @param Client $client
     * @param Data $dataHelper
     * @param Config $config
     * @param Cache\AbstractCache $cache
     * @param Synonyms $synonymsHelper
     */
    public function __construct(
        Client              $client,
        AutocompleteConfig  $config,
        Cache\AbstractCache $cache,
        Synonyms            $synonymsHelper
    ) {
    
        $this->_compatibility = $config->getCompatibility();
        $this->_config = $config;
        $this->_client = $client;
        $this->_cache = $cache;
        $this->_synonymsHelper = $synonymsHelper;

        $this->checkLogFlag();
    }

    /**
     * Check if the log reporting is enabled
     */
    private function checkLogFlag()
    {
        if (!$this->_logEnabled) {
            if ($this->_config->isFrontendLogEnabled()) {
                $this->_logEnabled = true;
                $formatter = new LineFormatter("[%datetime%] %channel% %level_name%: %message% %context% %extra%\n", 'Y-m-d H:i:s');
                $stream = new RotatingFileHandler(
                    BP . DIRECTORY_SEPARATOR . 'var' . DIRECTORY_SEPARATOR . 'log' . DIRECTORY_SEPARATOR . 'Wyomind_ElasticsearchCore_Frontend_Requests.log',
                    Logger::DEBUG
                );

                $stream->setFormatter($formatter);

                $this->_logger = new Logger('Wyomind ElasticsearchCore Requester');
                $this->_logger->pushHandler($stream);
            }
        }
    }

    /**
     * @param $skip
     */
    public function setSkipConfigurableChildRelation($skip)
    {
        $this->skipConfigurableChildRelation = $skip;
    }

    /**
     * @param bool $htmlMode
     */
    public function setHtmlMode(bool $htmlMode)
    {
        $this->htmlMode = $htmlMode;
    }

    /**
     * @param bool $debug
     */
    public function setDebug(bool $debug)
    {
        $this->debug = $debug;
    }

    /**
     * @param $buckets
     */
    public function setBucketsToBuild($buckets)
    {
        $this->bucketsToBuild = $buckets;
    }

    /**
     * @param $displayOutofstockProducts
     */
    public function setDisplayOutofstockProducts($displayOutofstockProducts)
    {
        $this->displayOutofstockProducts = $displayOutofstockProducts == 1;
    }


    /**
     * @param $useCategoryUrl
     */
    public function setUseCategoryUrl($useCategoryUrl)
    {
        $this->useCategoryUrl = $useCategoryUrl == 1;
    }

    /**
     * @param $searchField
     */
    public function setProductSearchField($searchField)
    {
        $this->productSearchField = $searchField;
    }

    /**
     * @param string $storeCode
     * @param string $type
     * @param string $searchTerm
     * @param $size
     * @param bool $highlightEnabled
     * @return array
     */
    public function searchByType($storeCode, $type, $searchTerm, $size, $highlightEnabled = true)
    {
        $start = microtime(true);

        $md5func = "md5";
        $md5 = $md5func($storeCode . $searchTerm . $type . $searchTerm . $size . ($highlightEnabled ? "1" : "0"));
        $data = $this->_cache->get($md5);
        if ($data) {
            $data['time'] = round((microtime(true) - $start) * 1000);
            $data['cache'] = true;
            return $data;
        }

        $this->_index = $this->_client->getIndexName($storeCode, false, $type);
        $typeConfig = $this->_config->getValue('types/' . $type);
        $params = $this->build($searchTerm, $typeConfig, $storeCode);

        // add limit to the ES request
        $this->buildLimit($params, $size);
        // add ordering to the ES request
        $this->buildOrder($storeCode, $params, 'score', 'desc', -1, $type);

        //$this->addHighlight($params, $searchTerm, $typeConfig['search_fields']);

        // execute the request
        $this->__log(strtoupper($type) . ": " . json_encode($params));
        $results = $this->_client->query($this->_index, $type, $params);

        // PAGING
        if ($this->_compatibility <= 6) {
            $amount = $this->buildPaging($results['hits']['total'], $size, 0);
        } else { // 7
            $amount = $this->buildPaging($results['hits']['total']['value'], $size, 0);
        }

        // FINAL DOCS
        $docs = $results['hits']['hits'];
        if ($highlightEnabled) {
            $this->postProcess($docs, $searchTerm);
        }

        $time = round((microtime(true) - $start) * 1000);
        $data = [
            'count' => $amount['total'],
            'docs' => array_map(function ($doc) {
                return $doc['_source'];
            }, $docs),
            'time' => $time
        ];

        $this->_cache->put($md5, $data);
        return $data;
    }

    /**
     * @param string $storeCode
     * @param string $searchTerm
     * @param int $size
     * @return array
     */
    public function getSuggestions($storeCode, $searchTerm, $size)
    {
        $start = microtime(true);

        $md5func = "md5";
        $md5 = $md5func($storeCode . $searchTerm . $searchTerm . $size);
        $data = $this->_cache->get($md5);
        if ($data) {
            $data['time'] = round((microtime(true) - $start) * 1000);
            $data['cache'] = true;
            return $data;
        }

        $suggestsResults = [];


        foreach ($this->_synonyms as $syno) {
            if ($syno != "" && $syno != $searchTerm && count($suggestsResults) < $size) {
                $tmpData = $this->getProducts($storeCode, 0, -1, $syno, 0, 1, 'score', 'asc', [], false, false, false);
                $suggestsResults[$syno] = ['text' => $syno, 'count' => $tmpData['amount'] == 0 ? $tmpData['amount'] : $tmpData['amount']['total']];
            }
        }


        $this->_index = $this->_client->getIndexName($storeCode, false, 'product');
        $suggestParams = [
            'body' => [
                'suggest' => [
                    'name' => [
                        'text' => $searchTerm,
                        'phrase' => [
                            'field' => 'name',
                            'gram_size' => 1,
                            'max_errors' => 0.9,
                            'direct_generator' => [
                                [
                                    'field' => 'name',
                                    'min_word_length' => 3
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        $this->__log("PRODUCT: " . json_encode($suggestParams));
        $response = $this->_client->query($this->_index, 'product', $suggestParams);
        if (isset($response['suggest']) && isset($response['suggest']['name'])) {
            foreach ($response['suggest']['name'] as $suggests) {
                foreach ($suggests['options'] as $option) {
                    if ($option['text'] != "" && $option['text'] != $searchTerm && count($suggestsResults) < $size && !in_array($option['text'], array_keys($suggestsResults))) {
                        $tmpData = $this->getProducts($storeCode, 0, -1, $option['text'], 0, 1, 'score', 'asc', [], false, false, false);
                        $suggestsResults[$option['text']] = ['text' => $option['text'], 'count' => $tmpData['amount']['total'] ?? $tmpData['amount']];
                    }
                }
            }
        }

        $result = array_slice($suggestsResults, 0, $size);

        $data = ['docs' => $result, 'count' => count($result), 'time' => round((microtime(true) - $start) * 1000)];
        $this->_cache->put($md5, $data);
        return $data;
    }

    /**
     * @param string $storeCode
     * @param $customerGroupId
     * @param int $categoryId
     * @param string $searchTerm
     * @param int $from
     * @param int $size
     * @param string $order
     * @param string $direction
     * @param array $filters
     * @param bool $loadFilters
     * @param bool $loadBuckets
     * @param bool $highlightEnabled
     * @param int $layerUpdateSorting
     * @param bool $raw
     * @return array
     */
    public function getProducts(
        $storeCode,
        $customerGroupId,
        $categoryId,
        $searchTerm,
        $from = 0,
        $size = 9,
        $order = 'position',
        $direction = 'asc',
        $filters = [],
        $loadFilters = true,
        $loadBuckets = true,
        $highlightEnabled = true,
        $layerUpdateSorting = 1,
        $raw = false,
        $ids = []
    ) {
    
        $this->setCustomerGroupId($customerGroupId);

        $this->_index = $this->_client->getIndexName($storeCode, false, 'product');

        $this->_attributeOptions = $this->_config->getValue('swatches'); // attribute options configuration (label <=> option id <=> swatch? text? ...

        $swatches = $this->_config->getValue('swatches');
        $newFilters = [];
        foreach ($filters as $filter => $values) {
            if ($filter == "price" || $filter == "final_price") {
                $values = $filters[$filter];
                if (isset($values[0]) && isset($values[1])) {
                    $values = [implode(',', $values)];
                }
                if (isset($values[0]) && substr($values[0], 0, 1) == '%') {
                    $values[0] = urldecode($values[0]);
                }
                $newFilters["final_price"] = $values;
            } elseif ($filter == "categories" || $filter == "categories_ids") {
                $newFilters["categories_ids"] = $filters[$filter];
            } elseif ($filter == "rating") {
                $newFilters[$filter] = $filters[$filter];
            } elseif (strtolower($filter) == "quantity_and_stock_status") {
                foreach ($values as $i => $value) {
                    $newFilters["quantity_and_stock_status_ids"][] = $values[$i] == "yes" ? "1" : "0";
                }
            } elseif (stripos($filter, "_ids") === false || $filter == "mirakl_shop_ids") {
                foreach ($swatches as $key => $swatch) {
                    if (strtolower($key) == strtolower($filter)) {
                        $newKey = $key . "_ids";
                        foreach ($values as $i => $value) {
                            $value = str_replace('+', '__PLUS__', $value);
                            $values[$i] = $this->getAttributeOptionId(
                                $key,
                                str_replace(
                                    '__PLUS__',
                                    '+',
                                    urldecode(
                                        htmlentities($value)
                                    )
                                )
                            );
                            if ($values[$i] == "") {
                                $values[$i] = $value;
                                $newKey = $key;
                            }
                        }
                        $newFilters[$newKey] = array_filter($values);
                        break;
                    }
                }
            } else {
                $newFilters[$filter] = $filters[$filter];
            }
        }

        if ($ids !== null && $ids !== '' && count(array_filter($ids))) {
            return $this->rawListing($storeCode, $ids, $from, $size, $order, $direction, $newFilters, $loadFilters, $loadBuckets, $layerUpdateSorting, $raw);
        }

        if ($categoryId != -1) {
            return $this->categoryListing($storeCode, $categoryId, $from, $size, $order, $direction, $newFilters, $loadFilters, $loadBuckets, $layerUpdateSorting, $raw);
        }

        if ($searchTerm != '') {
            return $this->searchListing($storeCode, urldecode($searchTerm), $from, $size, $order, $direction, $newFilters, $loadFilters, $loadBuckets, $highlightEnabled, $layerUpdateSorting, $raw);
        }

        return [];
    }

    /**
     * @param $customerGroupId
     */
    public function setCustomerGroupId($customerGroupId)
    {
        $this->_customerGroupId = $customerGroupId;
    }

    /**
     * @param $attributeCode
     * @param $optionLabel
     * @return int|string
     */
    public function getAttributeOptionId($attributeCode, $optionLabel)
    {
        foreach ($this->_attributeOptions[$attributeCode] as $id => $info) {
            if (isset($info['label'])) {
                $label = $this->formatFilter($info['label']);
                if (strcmp(mb_strtoupper($label, mb_internal_encoding()), mb_strtoupper($optionLabel, mb_internal_encoding())) == 0
                    || strcmp(mb_strtoupper(htmlentities($label), mb_internal_encoding()), mb_strtoupper($optionLabel, mb_internal_encoding())) == 0
                ) {
                    //if ($label == strtolower($optionLabel) || htmlentities($label) == strtolower($optionLabel)) {
                    return $id;
                }
            }
        }
        return "";
    }

    /**
     * @param $label
     * @return mixed|string
     */
    public function formatFilter($label)
    {
        $label = strtolower($label);
        $label = str_replace('/', '_', $label);
        $label = str_replace('&', '', $label);
        $label = str_replace('"', '_', $label);
        $label = str_replace('#', '_', $label);
        $label = str_replace('-', '_', $label);
        $label = str_replace('%', '', $label);
        $label = str_replace('  ', ' ', $label);
        $label = str_replace(' ', '_', $label);

        return $label;
    }

    /**
     * @param $storeCode
     * @param $ids
     * @param int $from
     * @param int $size
     * @param string $order
     * @param string $direction
     * @param array $filters
     * @param bool $loadFilters
     * @param bool $loadBuckets
     * @param int $layerUpdateSorting
     * @param bool $raw
     * @return array|mixed
     */
    public function rawListing($storeCode, $ids, $from = 0, $size = 9, $order = 'position', $direction = 'asc', $filters = [], $loadFilters = true, $loadBuckets = true, $layerUpdateSorting = 1, $raw = false)
    {

        $start = microtime(true);

        // just in case ids are string rather than int
        $ids = array_map('intval', $ids);


        $md5func = "md5";
        $md5 = $md5func($storeCode . implode($ids) . $from . $size . $order . $direction . print_r($filters, true) . ($loadFilters ? "1" : "0") . ($loadBuckets ? "1" : "0"));
        $data = $this->_cache->get($md5);
        if ($data) {
            $data['time'] = round((microtime(true) - $start) * 1000);
            $data['cache'] = true;
            return $data;
        }
        // ELS REQUEST
        $params = [
            'from' => $from,
            'body' => [
                'sort' => [],
                'query' => [
                    'function_score' => [
                        'query' => [
                            'bool' => [
                                'filter' => [
                                    [
                                        'terms' => [
                                            'id' => array_values($ids) // all except not visible individually and search only
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];


        // add limit to the ES request
        $this->buildLimit($params, $size);
        // add ordering to the ES request

        $this->buildOrder($storeCode, $params, $order, $direction, -2);

        $score = count($ids);

        if ($score > 0) {
            if ($this->_compatibility == 2) {
                $source = "return -ids.indexOf(doc['id'].value.intValue());";
                $params['body']['query']['function_score']['script_score']['script']['lang'] = 'groovy';
            } else {
                $source = "return " . $score . "-params.ids.indexOf(doc['id'].value.intValue());";
                $params['body']['query']['function_score']['boost_mode'] = "replace";
                $params['body']['query']['function_score']['script_score']['script']['lang'] = 'painless';
            }
            $params['body']['query']['function_score']['script_score']['script']['inline'] = $source;
            $params['body']['query']['function_score']['script_score']['script']['params']['ids'] = $ids;
        }

        if (!$this->displayOutofstockProducts && !isset($filters['quantity_and_stock_status_ids'])) {
            $params['body']['query']['function_score']['query']['bool']['filter'][] = [
                'term' => [
                    'quantity_and_stock_status_ids' => 1//true
                ]
            ];
        }

        // copy of the ES request without any filter
        $withoutFilterParams = json_decode(json_encode($params), true); // decode(encode) to avoid references variables override ($query)
        // apply the filters to the ES request
        $selectedFilters = []; // selected filters in the layered navigation

        $this->applyFilters($selectedFilters, $filters, $params);

        // execute the request
        $this->__log("PRODUCT: " . json_encode($params));
        $results = $this->_client->query($this->_index, 'product', $params);

        // get the products
        $filteredProducts = $results['hits']['hits'];

        // products matching the current page only
        $slicedProducts = [];
        $options = $this->selectedFiltersToOptions($selectedFilters);

        $this->postProcessProducts($slicedProducts, $filteredProducts, $options, true);


        // PAGING
        if ($this->_compatibility <= 6) {
            $amount = $this->buildPaging($results['hits']['total'], $size, $from);
        } else {
            $amount = $this->buildPaging($results['hits']['total']['value'], $size, $from);
        }

        // FILTERS BUCKETS
        // modify the ES query to retrieve the maximum of products (10k)
        $withoutFilterParams['size'] = 10000;
        $withoutFilterParams['from'] = 0;
        $rawResults = $results;
        $this->__log("PRODUCT: " . json_encode($withoutFilterParams));
        $results = $this->_client->query($this->_index, 'product', $withoutFilterParams);
        $products = $results['hits']['hits'];

        // aggregations of all product attributes values
        if ($loadBuckets) {
            $buckets = $this->buildBuckets($withoutFilterParams, $products, $filters, '-1', $layerUpdateSorting);
        } else {
            $buckets = [];
        }


        // FINAL RESULT
        $data = [
            'products' => $slicedProducts,
            'ids' => $ids,
            'amount' => $amount,
            'aggregations' => $buckets,
            'selectedFilters' => $loadFilters ? $selectedFilters : [],
            'options' => $options,
            'time' => round((microtime(true) - $start) * 1000)
        ];
        if ($raw) {
            $data['raw'] = $rawResults;
        }
        $this->_cache->put($md5, $data);
        return $data;
    }

    /**
     * @param array $params
     * @param string $size
     */
    public function buildLimit(&$params, $size)
    {
        // size
        if ($size != 'all') {
            $params['size'] = $size;
        } else {
            $params['size'] = 10000; // 10k = max allowed size
        }
    }

    /**
     * @param array $params
     * @param string $order
     * @param string $direction
     * @param int $categoryId
     */
    public function buildOrder($storeCode, &$params, $order, $direction, $categoryId = -1, $type = "product")
    {
        $inStockProductsFirst = $type == "product" && $this->_config->getValue('in_stock_products_first');

        if ($inStockProductsFirst) {
            $params['body']['sort'] = [['quantity_and_stock_status_ids' => ['order' => 'desc']]];
        } else {
            $params['body']['sort'] = [];
        }
        // order
        if ($order == 'position' && $categoryId > 1) {
            // check if mapping for the category exists
            $prefix = $this->_config->getIndexPrefix();
            $indice = strtolower($prefix . $storeCode . "_" . $type);
            $mapping = $this->_client->getMapping($indice, "categories_position.$categoryId");
            $mapping = array_pop($mapping);
            if (isset($mapping['mappings']['properties']['categories_position']['properties'][$categoryId])) {
                $params['body']['sort'][] = [
                    "categories_position.$categoryId" => [
                        'order' => $direction
                    ]
                ];
            }
        } elseif ($order == 'position' && $categoryId == -2) { // amasty landing page
            $params['body']['sort'][] = [
                '_score' => [
                    'order' => $direction == "asc" ? "desc" : "asc"
                ]
            ];
        } elseif ($order == 'name') {
            $params['body']['sort'][] = [
                'name.raw' => [
                    'order' => $direction
                ]
            ];
        } elseif ($order == 'price') {
            $params['body']['sort'][] = [
                'prices_' . $this->_customerGroupId . '.final_price' => [
                    'order' => $direction
                ]
            ];
        } elseif ($order == 'price_asc') { // Amasty ImprovedSorting
            $params['body']['sort'][] = [
                'prices_' . $this->_customerGroupId . '.final_price' => [
                    'order' => 'asc'
                ]
            ];
        } elseif ($order == 'price_desc') { // Amasty ImprovedSorting
            $params['body']['sort'][] = [
                'prices_' . $this->_customerGroupId . '.final_price' => [
                    'order' => 'desc'
                ]
            ];
        } elseif ($order == 'rating') {
            $params['body']['sort'][] = [
                'rating' => [
                    'order' => $direction
                ]
            ];
        } elseif ($order == 'new') { // Amasty ImprovedSorting
            $params['body']['sort'][] = [
                'created_at' => [
                    'order' => $direction
                ]
            ];
        } elseif ($order == 'score' || $order == 'relevance') {
            $params['body']['sort'][] = [
                '_score' => [
                    'order' => $direction
                ]
            ];
        } elseif ($order == 'position' && $categoryId == -1) {
            $params['body']['sort'][] = [
                '_score' => [
                    'order' => $direction
                ]
            ];
        } else {
            if ($order != "") {
                $params['body']['sort'][] = [
                    $order => [
                        'order' => $direction
                    ]
                ];
            }
        }
    }

    /**
     * @param $selectedFilters
     * @param $filters
     * @param $params
     */
    public function applyFilters(&$selectedFilters, $filters, &$params)
    {
        foreach ($filters as $field => $values) {
            if (empty(trim($field))) {
                continue;
            }
            if (!is_array($values)) {
                $values = [$values];
            }

            $values = array_filter($values, function ($elt) {
                return $elt !== null && $elt !== "";
            });
            if (count($values)) {
                $this->addFilter($field, $values, $params, $selectedFilters);
                // keep this line in case we want to show the number of products per filter in the breadcrumb
                //$results = $this->_client->query($this->_index, 'product', $params);
                $selectedFilters[$field]['count'] = 0;// $results['hits']['total'];
            }
        }
    }

    /**
     * @param $field
     * @param $values
     * @param $params
     * @param $selectedFilters
     */
    private function addFilter($field, $values, &$params, &$selectedFilters)
    {

        if ($field == 'price' || $field == 'final_price') { // price ?
            if (count($values) == 1) {
                $values = $values[0];
                $values = str_replace(['[', ']'], '', $values);
                $tmpValues = explode(',', $values);
                $values = [];
                $values['min'] = str_replace('min:', '', $tmpValues[0]);
                $values['max'] = str_replace('max:', '', $tmpValues[1]);
            }
            $values['min'] = $values['min'] ?? 0;
            $values['max'] = $values['max'] ?? INF;
            $this->_priceFilterValues = $values;
            $selectedFilters[$field] = [
                'values' => $values
            ];
            if ($this->_compatibility == 7 || $this->_compatibility == 6 || $this->_compatibility == 5) {
                $params['body']["query"]["function_score"]["query"]['bool']['filter'][] = [
                    'range' => [
                        'prices_' . $this->_customerGroupId . '.final_price' => [
                            'gte' => $values['min'],
                            'lte' => $values['max']
                        ]
                    ]
                ];
            } elseif ($this->_compatibility == 2) {
                $params['body']['filter']['bool']['must'][] = [
                    'range' => [
                        'prices_' . $this->_customerGroupId . '.final_price' => [
                            'gte' => $values['min'],
                            'lte' => $values['max']
                        ]
                    ]
                ];
            }
        } elseif ($field == 'rating') { // rating ?
            $selectedFilters[$field] = [
                'values' => array_flip($values) // key = value; value = key
            ];
            // ES query
            $ratingFilters = ['bool' => ['should' => []]];
            foreach ($values as $value) {
                $value = str_replace('_', '-', $value);
                if ($value != -1) {
                    if ($this->_compatibility == 7 || $this->_compatibility == 6 || $this->_compatibility == 5) {
                        $ratingFilters['bool']['should'][] = [
                            'range' => [
                                'rating' => [
                                    'gte' => $value,
                                    'lt' => $value + 20
                                ]
                            ]
                        ];
                    } elseif ($this->_compatibility == 2) {
                        $params['body']['filter']['bool']['should'][] = [
                            'range' => [
                                'rating' => [
                                    'gte' => $value,
                                    'lt' => $value + 20
                                ]
                            ]
                        ];
                    }
                } else {
                    if ($this->_compatibility == 7 || $this->_compatibility == 6 || $this->_compatibility == 5) {
                        $ratingFilters['bool']['should'][] = [
                            'term' => [
                                'rating' => '-1'
                            ]
                        ];
                    } elseif ($this->_compatibility == 2) {
                        $params['body']['filter']['bool']['should'][] = [
                            'term' => [
                                'rating' => '-1'
                            ]
                        ];
                    }
                }
            }
            if ($this->_compatibility == 7 || $this->_compatibility == 6 || $this->_compatibility == 5) {
                $params['body']["query"]["function_score"]["query"]['bool']['filter'][] = $ratingFilters;
            }
        } elseif ($field == 'categories' || $field == 'categories_ids') {
            if (count($values) == 1 && $values[0] == 2) {
                return;
            }
            $tmp = [
                'label' => __('Categories')
            ];
            $catTree = $this->_config->getCategoryTree();
            foreach ($values as $value) {
                $tmp['values'][$value] = $catTree[$value]['label'];
            }
            $selectedFilters[$field] = $tmp;
            if ($this->_compatibility == 7 || $this->_compatibility == 6 || $this->_compatibility == 5) {
                $params['body']["query"]["function_score"]["query"]['bool']['filter'][] = [
                    'terms' => [
                        $field => $values
                    ]
                ];
            } elseif ($this->_compatibility == 2) {
                $params['body']['filter']['bool']['must'][] = [
                    "terms" => [
                        $field => $values
                    ]
                ];
            }
        } else {
            // selected filters
            if (strpos($field, '_ids') !== false) {
                $actualField = substr($field, 0, -4);
            } else {
                $actualField = $field;
            }
//            if (!isset($this->_attributeOptions[$actualField])) {
//                $actualField = $this->getAttributeCodeFromLabel($actualField);
//            }

            $tmp = [
                'label' => (isset($this->_attributeOptions[$actualField]) ? $this->_attributeOptions[$actualField]['label'] : ""),
            ];

            foreach ($values as $k => $value) {
                if (is_array($value)) {
                    $values[$k] = $value[0];
                    $value = $value[0];
                }

                //if (!is_numeric($value)) {


                if ($value === "") {
                    unset($values[$k]);
                    continue;
                }
                $values[$k] = $value;
                //}

                $tmp['values'][$value] = (isset($this->_attributeOptions[$actualField]) && isset($this->_attributeOptions[$actualField][$value]) ? $this->_attributeOptions[$actualField][$value]['label'] : "");
                if ($tmp['values'][$value] == "") {
                    $tmp['values'][$value] = $value == "1" ? "Yes" : "No";
                }
            }

            if (count($values) == 0) {
                return;
            }
            $selectedFilters[$field] = $tmp;
            if ($this->_compatibility == 7 || $this->_compatibility == 6 || $this->_compatibility == 5) {
//                foreach ($values as $value) {
//                    $params['body']["query"]["function_score"]["query"]['bool']['filter'][] = [
//                        'term' => [
//                            $field => $value
//                        ]
//                    ];
//                }
                $params['body']["query"]["function_score"]["query"]['bool']['filter'][] = [
                    'terms' => [
                        $field => array_values($values)
                    ]
                ];
            } elseif ($this->_compatibility == 2) {
                $params['body']['filter']['bool']['must'][] = [
                    "terms" => [
                        $field => array_values($values)
                    ]
                ];
            }
        }

    }

    /**
     * Add a message to the log file
     * @param string $message
     */
    public function __log($message)
    {
        if ($this->_logEnabled) {
            $this->_logger->info($message);
        }
    }

    /**
     * @param $selectedFilters
     * @return array
     */
    private function selectedFiltersToOptions($selectedFilters)
    {
        $options = [];
        foreach ($selectedFilters as $attributeCode => $infos) {
            if (strpos($attributeCode, "_ids") !== false) {
                $attributeCode = substr($attributeCode, 0, -4);
                $attributeId = $this->getAttributeId($attributeCode);
                $options[$attributeId] = array_keys($infos['values']);
                $options[$attributeCode] = array_keys($infos['values']);
            }
        }
        return $options;
    }

    /**
     * @param $attributeCode
     * @return int|string
     */
    public function getAttributeId($attributeCode)
    {
        if (isset($this->_attributeOptions[$attributeCode])) {
            return $this->_attributeOptions[$attributeCode]['id'] ?? '0';
        }
        return 0;
    }

    /**
     * @param array $slicedProducts
     * @param array $filteredProducts
     */
    public function postProcessProducts(&$slicedProducts, $filteredProducts, $options = [], $category = false)
    {


        foreach ($filteredProducts as $product) {
            $source = $product['_source'];
            $source['_score'] = $product['_score'];


            if (isset($source['configurable_index'])) {
                $productSelection = json_decode($source['configurable_index'], true);
                foreach ($options as $attId => $valId) {
//                    $tmpProductSelection = [];
                    $productSelection = array_filter($productSelection, function ($elt) use ($attId, $valId) {
                        return isset($elt[$attId]) && in_array($elt[$attId], $valId);
                    });
                }

                if (count($productSelection) && !$this->_config->getValue('display_parent_image')) {
                    $keys = array_keys($productSelection);
                    $productId = array_pop($keys);
                    $images = json_decode($source['configurable_images'], true);
                    if (isset($images[$productId]) && strpos($images[$productId]['img'], 'placeholder') === false) {
                        if (!$category || !isset($source['image']) || empty($source['image'])) {
                            $image = $images[$productId]['img'];
                            $source['image'] = $image;
                            $source['base_image'] = $image;
                            $source['additional_image'] = $image;
                        }
                    }
                }
            }

            // remove not useful attributes
            foreach ($this->_attributeToRemove as $attribute) {
                if (isset($source[$attribute])) {
                    unset($source[$attribute]);
                }
            }

            foreach (array_keys($source) as $key) {
                if (strpos($key, 'cat_pos_') !== false) {
                    unset($source[$key]);
                    continue;
                }


                if (strpos($key, 'prices_') === 0) {
                    if ($key != 'prices_' . $this->_customerGroupId) {
                        unset($source[$key]);
                        continue;
                    }
                }

                if (is_string($source[$key]) && strpos($source[$key], "{{media url=") !== false) {
                    $source[$key] = preg_replace('/{{media url=("|&quot;)(.*)("|&quot;)}}/', "media/\\2", $source[$key]);
                }
            }

            if (isset($source['options_prices'])) {
                $source['options_prices'] = json_decode($source['options_prices'], true);
            }
            if (isset($source['options_prices']['_' . $this->_customerGroupId])) {
                $source['options_prices'] = $source['options_prices']['_' . $this->_customerGroupId];
            }

            // retrieve information for the swatch attributes
            if (isset($source['configurable_options'])) {
                foreach ($source['configurable_options'] as $key => $option) {
                    unset($source['configurable_options'][$key]);
                    if (isset($this->_attributeOptions[$option]) && isset($source[$option . '_ids'])) {
                        $source['configurable_options'][$option] = [
                            'id' => $this->_attributeOptions[$option]['id'],
                            'label' => $this->_attributeOptions[$option]['label'],
                            'visualSwatch' => $this->_attributeOptions[$option]['visualSwatch'],
                            'textSwatch' => $this->_attributeOptions[$option]['textSwatch'],
                            'values' => []
                        ];
                        if (!is_array($source[$option . '_ids'])) {
                            $source[$option . '_ids'] = [$source[$option . '_ids']];
                        }
                        foreach ($source[$option . '_ids'] as $optionValue) {
                            if (isset($this->_attributeOptions[$option][$optionValue])) {
                                if (isset($this->_attributeOptions[$option][$optionValue]['options'])) {
                                    $source['configurable_options'][$option]['values'][] = [
                                        'id' => $optionValue,
                                        'label' => $this->_attributeOptions[$option][$optionValue]['label'],
                                        'swatch' => $this->_attributeOptions[$option][$optionValue]['options']['swatch']
                                    ];
                                } else {
                                    $source['configurable_options'][$option]['values'][] = [
                                        'id' => $optionValue,
                                        'label' => $this->_attributeOptions[$option][$optionValue]['label'],
                                        'swatch' => $this->_attributeOptions[$option][$optionValue]['label']
                                    ];
                                }
                            }
                        }


                        // only for reply size optimization but required for multifaceted autocomplete
                        //unset($source[$option . "_ids"]);
                    }
                }
            }
            if (!empty($source['categories'])) {
                if (is_array($source['categories'])) {
                    uasort($source['categories'], function ($a, $b) {
                        return substr_count($a, '>') < substr_count($b, '>') ? -1 : 1;
                    });
                    //$source['category'] = array_pop($source['categories']);
                    $source['category'] = array_shift($source['categories']);
                } else {
                    $split = explode(',', $source['categories']);
                    uasort($split, function ($a, $b) {
                        return substr_count($a, '>') < substr_count($b, '>') ? -1 : 1;
                    });
                    //$source['category'] = array_pop($split);
                    $source['category'] = array_shift($split);
                }
            }

            foreach (array_keys($source) as $key) {
                if (strpos($key, 'options_prices_') !== false) {
                    unset($source[$key]);
                }
            }


            $slicedProducts[] = $source;
        }
    }

    /**
     * @param $total
     * @param $size
     * @param $from
     * @return array
     */
    public function buildPaging($total, $size, $from)
    {
        if ($size != 'all') {
            $nbPages = ceil($total / $size);
            $current = ($from + $size) / $size;
        } else {
            $size = $total;
            $nbPages = 1;
            $current = 1;
        }

        // list of pages to display
        $pages = [];
        for ($i = 1; $i <= $nbPages; $i++) {
            $pages[] = $i;
        }
        if ($current <= 3) {
            $pages = array_slice($pages, 0, 5);
        } elseif ($current >= $nbPages - 2) {
            $pages = array_slice($pages, ($nbPages - 5 > 0) ? $nbPages - 5 : 0, 5);
        } else {
            $pages = array_slice($pages, $current - 3, 5);
        }
        $previous = $nbPages > 1 && $current != 1; // display the "previous" button?
        $next = $nbPages > 1 && $current != $nbPages; // display the "next" button?

        return ['total' => $total, 'current' => $current, 'pages' => $pages, 'previous' => $previous, 'next' => $next, 'size' => $size];
    }

    /**
     * @param $params
     * @param $products
     * @param $filters
     * @param int $categoryId
     * @param int $layerUpdateSorting
     * @return array
     */
    public function buildBuckets(&$params, $products, $filters, $categoryId = -1, $layerUpdateSorting = 1)
    {

        $buckets = [];
        $done = [];

        $this->buildBucket($buckets, $products, -1, $categoryId);

        foreach ($filters as $field => $values) {
            $values = array_filter($values, function ($elt) {
                return $elt !== null && $elt !== "";
            });

            if (empty(trim($field)) || empty($values)) {
                continue;
            }

            if (count($done)) {
                if ($this->skipConfigurableChildRelation && isset($params['body']['query']['function_score'])) {
                    $params['body']['post_filter']['bool']['must'] = $params['body']['query']['function_score']['query']['bool']['filter'];
                    unset($params['body']['query']['function_score']);
                    if (empty($params['body']['query'])) {
                        unset($params['body']['query']);
                    }
                    if (isset($params['body']['post_filter']['terms'])) {
                        $params['body']['post_filter']['bool']['must'][] = ['terms' => $params['body']['post_filter']['terms']];
                        unset($params['body']['post_filter']['terms']);
                    }
                }
                $this->__log("PRODUCT: " . json_encode($params));
                $results = $this->_client->query($this->_index, 'product', $params);
                $products = $results['hits']['hits'];
            }

            $this->buildBucket($buckets, $products, $field, $categoryId);
            $this->addFilter($field, $values, $params, $null);
            $done[] = $field;
        }

        if ($this->skipConfigurableChildRelation && isset($params['body']['query']['function_score'])) {
            $params['body']['post_filter']['bool']['must'] = $params['body']['query']['function_score']['query']['bool']['filter'];
            unset($params['body']['query']['function_score']);
            if (empty($params['body']['query'])) {
                unset($params['body']['query']);
            }
            if (isset($params['body']['post_filter']['terms'])) {
                $params['body']['post_filter']['bool']['must'][] = ['terms' => $params['body']['post_filter']['terms']];
                unset($params['body']['post_filter']['terms']);
            }
        }
        $this->__log("PRODUCT: " . json_encode($params));
        $results = $this->_client->query($this->_index, 'product', $params);
        $products = $results['hits']['hits'];

        $this->buildBucket($buckets, $products, "", $categoryId, $done);

        if (isset($buckets['quantity_and_stock_status_ids'])) {
            $buckets['quantity_and_stock_status_ids']['label'] = __('In Stock');
            if (isset($buckets['quantity_and_stock_status_ids']['values'][1]['count'])) {
                $buckets['quantity_and_stock_status_ids']['values'][1]['label'] = __('Yes');
            }
            if (isset($buckets['quantity_and_stock_status_ids']['values'][0]['count'])) {
                $buckets['quantity_and_stock_status_ids']['values'][0]['label'] = __('No');
            }
        }

        // other sorting options
        foreach ($buckets as $attributeCode => $info) {
            if (!in_array($attributeCode, ["image", "base_image", "final_price", "categories", "categories_ordered", "rating"])) {
                if (isset($buckets[$attributeCode]['values'])) {
                    $values = $buckets[$attributeCode]['values'];
                    // native sort
                    if ($layerUpdateSorting == 1) {
                        usort($values, function ($a, $b) {
                            if ((int)$a['position'] == (int)$b['position']) {
                                return strcmp((string)$a['label'], (string)$b['label']);
                            }
                            return (int)$a['position'] > (int)$b['position'] ? 1 : -1;
                        });
                        // alphabetical sort
                    } elseif ($layerUpdateSorting == 2) {
                        usort($values, function ($a, $b) {
                            return strcmp($a['label'], $b['label']);
                        });
                        // count result sort
                    } elseif ($layerUpdateSorting == 3) {
                        usort($values, function ($a, $b) {
                            return $a['count'] < $b['count'] ? 1 : -1;
                        });
                    }
                    $buckets[$attributeCode]['values'] = $values;
                }
            } elseif ($attributeCode == "rating" && $layerUpdateSorting == 3) {
                // count result sort
                usort($info, function ($a, $b) {
                    return $a['count'] < $b['count'] ? 1 : -1;
                });
                $buckets[$attributeCode] = $info;
            }
        }
        return $buckets;
    }

    /**
     * @param $buckets
     * @param $products
     * @param $field
     * @param $categoryId
     * @param array $done
     */
    public function buildBucket(&$buckets, $products, $field, $categoryId, $done = [])
    {
        if (in_array($field, $done)) {
            return;
        }

        if ($field == 'final_price' || ($field == '' && !in_array('final_price', $done))) {
            //######################################################################
            // PRICES FILTER
            //######################################################################
            if (!empty($products)) {
                foreach ($products as $product) {
                    if (isset($product['_source']['prices_' . $this->_customerGroupId])) {
                        $value = (string)$product['_source']['prices_' . $this->_customerGroupId]['final_price'];
                        if (!isset($buckets['final_price'][$value])) {
                            $buckets['final_price'][$value] = 1;
                        } else {
                            $buckets['final_price'][$value]++;
                        }
                    }
                }
                if (isset($buckets['final_price'])) {
                    $max = max(array_keys($buckets['final_price']));
                    $min = min(array_keys($buckets['final_price']));
                    if ($min === "") {
                        $min = 0;
                    }
                    $min = floor((int)$min);
                    $max = ceil((int)$max);
                    $buckets['final_price'] = [];
                    $buckets['final_price']['max'] = $max;
                    $buckets['final_price']['min'] = $min;
                    $buckets['final_price']['values'] = empty($this->_priceFilterValues) ? ['min' => $min, 'max' => $max] : $this->_priceFilterValues;
                } else {
                    $buckets['final_price'] = ["max" => 0, "min" => 0, "values" => ['min' => 0, 'max' => 0]];
                }
            }
        }
        if ($field == 'rating' || ($field == '' && !in_array('rating', $done)) || $field == -1) {
            //######################################################################
            // RATING FILTERS
            //######################################################################
            if (!empty($products)) {
                $tmpBuckets = [];
                foreach ($products as $product) {
                    if (isset($product['_source']['rating']) && $product['_source']['rating'] > -1) {
                        $value = floor($product['_source']['rating'] / 20) * 20;
                    } else {
                        $value = -1;
                    }
                    if (!isset($tmpBuckets[$value])) {
                        $tmpBuckets[$value] = ['count' => 1, 'rating' => $value];
                    } else {
                        $tmpBuckets[$value]['count']++;
                    }
                }
                krsort($tmpBuckets);
                foreach ($tmpBuckets as $key => $value) {
                    $buckets['rating'][$key] = $field == -1 ? ['count' => 0, 'rating' => $key] : $value;
                }
            }
        }
        if ($field == 'categories_ids' || ($field == '' && !in_array('categories_ids', $done)) || $field == -1) {
            //######################################################################
            // CATEGORIES FILTERS
            //######################################################################
            if (!empty($products)) {
                if (isset($buckets['categories'])) {
                    $tmpBuckets = $buckets['categories'];
                } else {
                    $tmpBuckets = [];
                }
                $catTree = $this->_config->getCategoryTree();
                foreach ($products as $product) {
                    if (isset($product['_source']['categories_ids'])) {
                        foreach ($product['_source']['categories_ids'] as $catId) {
                            if (isset($catTree[$catId]) && (($categoryId != -1 && stripos($catTree[$catId]['path'], '/' . $categoryId . '/') !== false) || $categoryId == -1)) {
                                if (!isset($tmpBuckets[$catId])) {
                                    $tmpBuckets[$catId] = $catTree[$catId];
                                    $tmpBuckets[$catId]['count'] = $field == -1 ? -1 : 1;
                                    $tmpBuckets[$catId]['id'] = $catId;
                                } else {
                                    if ($field != -1) {
                                        $tmpBuckets[$catId]['count']++;
                                        if ($tmpBuckets[$catId]['count'] == 0) {
                                            $tmpBuckets[$catId]['count']++;
                                        }
                                    }
                                }
                                $path = explode("/", rtrim($catTree[$catId]['path'], '/'));
                                array_pop($path);
                                foreach ($path as $id) {
                                    if ($id > 2 && isset($catTree[$id])) {
                                        if (!isset($tmpBuckets[$id])) {
                                            $tmpBuckets[$id] = $catTree[$id];
                                            $tmpBuckets[$id]['count'] = $field == -1 ? -1 : 0;
                                            $tmpBuckets[$id]['id'] = $id;
                                        } elseif ($field != -1 && $tmpBuckets[$id]['count'] == -1) {
                                            $tmpBuckets[$id]['count'] = 0;
                                        }
                                        $tmpBuckets[$id]['children'] = true;
                                    }
                                }
                            }
                        }
                    }
                }
                uasort($tmpBuckets, function ($a, $b) {
                    if ($a['level'] == $b['level']) {
                        return $a['position'] > $b['position'] ? 1 : -1;
                    }
                    return $a['level'] > $b['level'] ? 1 : -1;
                });

                // keep the order for javascript
                $newTmpBuckets = [];
                $catI = 0;
                foreach (array_keys($tmpBuckets) as $b) {
                    $newTmpBuckets[$catI] = $b;
                    $catI++;
                }
                $buckets['categories_ordered'] = $newTmpBuckets;
                $buckets['categories'] = $tmpBuckets;
                if ($categoryId != -1) {
                    $found = false;
                    foreach ($buckets['categories'] as $catId => $info) {
                        if ($catId == $categoryId) {
                            break;
                        }
                        if (($key = array_search($catId, $newTmpBuckets)) !== false) {
                            unset($newTmpBuckets[$key]);
                        }
                    }
                }
                $buckets['categories_ordered'] = $newTmpBuckets;
                $buckets['categories'] = $tmpBuckets;
            }
        }
        if ($field != '' && $field != -1) {
            //######################################################################
            // OTHER FILTERS
            //######################################################################
            foreach ($products as $product) {
                if (isset($product['_source'][$field])) {
                    $values = $product['_source'][$field];
                    if (strpos($field, '_ids') !== false/* && $field != "quantity_and_stock_status_ids"*/) {
                        $actualKey = substr($field, 0, -4);
                        if ($this->bucketsToBuild != null && !in_array($actualKey, $this->bucketsToBuild)) {
                            continue;
                        }
                        if (isset($this->_attributeOptions[$actualKey])) {
                            if (!isset($buckets[$field])) {
                                $buckets[$field] = [
                                    'label' => $this->_attributeOptions[$actualKey]['label'],
                                    'visualSwatch' => $this->_attributeOptions[$actualKey]['visualSwatch'],
                                    'textSwatch' => $this->_attributeOptions[$actualKey]['textSwatch'],
                                    'values' => []
                                ];
                            }
                            if (!is_array($values)) {
                                $value = $values;
                                if (!isset($buckets[$field]['values'][$value])) {
                                    if (isset($this->_attributeOptions[$actualKey][$value])) {
                                        $buckets[$field]['values'][$value] = [
                                            'id' => $value,
                                            'count' => 1,
                                            'label' => $this->_attributeOptions[$actualKey][$value]['label'],
                                            'type' => $this->_attributeOptions[$actualKey][$value]['options']['type'],
                                            'data' => $this->_attributeOptions[$actualKey][$value]['options']['swatch'],
                                            'image' => $this->_attributeOptions[$actualKey][$value]['image'] ?? "",
                                            'position' => $this->_attributeOptions[$actualKey][$value]['position'] ?? 0,
                                        ];
                                    }
                                } else {
                                    $buckets[$field]['values'][$value]['count']++;
                                }
                            } else {
                                foreach ($values as $value) {
                                    if (!isset($buckets[$field]['values'][$value])) {
                                        if (isset($this->_attributeOptions[$actualKey][$value])) {
                                            $buckets[$field]['values'][$value] = [
                                                'id' => $value,
                                                'count' => 1,
                                                'label' => $this->_attributeOptions[$actualKey][$value]['label'],
                                                'type' => $this->_attributeOptions[$actualKey][$value]['options']['type'],
                                                'data' => $this->_attributeOptions[$actualKey][$value]['options']['swatch'],
                                                'image' => $this->_attributeOptions[$actualKey][$value]['image'] ?? "",
                                                'position' => $this->_attributeOptions[$actualKey][$value]['position'] ?? 0,
                                            ];
                                        }
                                    } else {
                                        $buckets[$field]['values'][$value]['count']++;
                                    }
                                }
                            }
                        }
                    } elseif ($values === true || $values === false || $values === 1 || $values === 0) {
                        if (!isset($buckets[$field])) {
                            $buckets[$field] = [
                                'label' => $this->_attributeOptions[$field]['label'],
                                'visualSwatch' => false,
                                'textSwatch' => false,
                                'boolean' => true,
                                'values' => []
                            ];
                            $buckets[$field]['values'][false] = [
                                'id' => 0,
                                'count' => 0,
                                'label' => __('No'),
                                'type' => "boolean",
                                'data' => "",
                                'image' => "",
                                "position" => 0,
                            ];
                            $buckets[$field]['values'][true] = [
                                'id' => 1,
                                'count' => 0,
                                'label' => __('Yes'),
                                'type' => "boolean",
                                'data' => "",
                                'image' => "",
                                "position" => 0,
                            ];
                        }
                        $buckets[$field]['values'][$values]['count']++;
                    }
                }
            }
        } else {
            foreach ($products as $product) {
                foreach ($product['_source'] as $key => $values) {
                    if (in_array($key, $done)) {
                        continue;
                    }
                    if (strpos($key, '_ids') !== false/* && $key != "quantity_and_stock_status_ids"*/) {
                        $actualKey = substr($key, 0, -4);

                        if (isset($this->_attributeOptions[$actualKey])) {
                            if (!isset($buckets[$key])) {
                                $buckets[$key] = [
                                    'label' => $this->_attributeOptions[$actualKey]['label'],
                                    'visualSwatch' => $this->_attributeOptions[$actualKey]['visualSwatch'],
                                    'textSwatch' => $this->_attributeOptions[$actualKey]['textSwatch'],
                                    'values' => []
                                ];
                            }

                            if (!is_array($values)) {
                                $value = $values;
                                if (!isset($buckets[$key]['values'][$value])) {
                                    if (isset($this->_attributeOptions[$actualKey][$value])) {
                                        if (isset($this->_attributeOptions[$actualKey][$value]['options'])) {
                                            $buckets[$key]['values'][$value] = [
                                                'id' => $value,
                                                'count' => $field == -1 ? 0 : 1,
                                                'label' => $this->_attributeOptions[$actualKey][$value]['label'],
                                                'position' => $this->_attributeOptions[$actualKey][$value]['position'],
                                                'type' => $this->_attributeOptions[$actualKey][$value]['options']['type'],
                                                'data' => $this->_attributeOptions[$actualKey][$value]['options']['swatch'],
                                                'image' => $this->_attributeOptions[$actualKey][$value]['image'] ?? "",
                                            ];
                                        } else {
                                            $buckets[$key]['values'][$value] = [
                                                'id' => $value,
                                                'count' => $field == -1 ? 0 : 1,
                                                'label' => $this->_attributeOptions[$actualKey][$value]['label'],
                                                'type' => 0,
                                                'data' => $this->_attributeOptions[$actualKey][$value]['label'],
                                                'image' => $this->_attributeOptions[$actualKey][$value]['image'] ?? "",
                                                'position' => $this->_attributeOptions[$actualKey][$value]['position'] ?? 0
                                            ];
                                        }
                                    }
                                } else {
                                    if ($field != -1) {
                                        $buckets[$key]['values'][$value]['count']++;
                                    }
                                }
                            } else {
                                foreach ($values as $value) {
                                    if (!isset($buckets[$key]['values'][$value])) {
                                        if (isset($this->_attributeOptions[$actualKey][$value])) {
                                            if (isset($this->_attributeOptions[$actualKey][$value]['options'])) {
                                                $buckets[$key]['values'][$value] = [
                                                    'id' => $value,
                                                    'count' => $field == -1 ? 0 : 1,
                                                    'label' => $this->_attributeOptions[$actualKey][$value]['label'],
                                                    'position' => $this->_attributeOptions[$actualKey][$value]['position'],
                                                    'type' => $this->_attributeOptions[$actualKey][$value]['options']['type'],
                                                    'data' => $this->_attributeOptions[$actualKey][$value]['options']['swatch'],
                                                    'image' => $this->_attributeOptions[$actualKey][$value]['image'] ?? ""
                                                ];
                                            } else {
                                                $buckets[$key]['values'][$value] = [
                                                    'id' => $value,
                                                    'count' => $field == -1 ? 0 : 1,
                                                    'label' => $this->_attributeOptions[$actualKey][$value]['label'],
                                                    'type' => 0,
                                                    'data' => $this->_attributeOptions[$actualKey][$value]['label'],
                                                    'image' => $this->_attributeOptions[$actualKey][$value]['image'] ?? "",
                                                    'position' => $this->_attributeOptions[$actualKey][$value]['position'] ?? 0,
                                                ];
                                            }
                                        }
                                    } else {
                                        if ($field != -1) {
                                            $buckets[$key]['values'][$value]['count']++;
                                        }
                                    }
                                }
                            }
                        }
                    } else {
                        if ($values === true || $values === false || $values === 1 || $values === 0) {
                            if (!isset($buckets[$key]) && isset($this->_attributeOptions[$key])) {
                                $buckets[$key] = [
                                    'label' => $this->_attributeOptions[$key]['label'],
                                    'visualSwatch' => false,
                                    'textSwatch' => false,
                                    'boolean' => true,
                                    'values' => []
                                ];
                                $buckets[$key]['values'][false] = [
                                    'id' => 0,
                                    'count' => $field == -1 ? 0 : 1,
                                    'label' => __('No'),
                                    'type' => "boolean",
                                    'data' => "",
                                    'image' => "",
                                    "position" => 0,
                                ];
                                $buckets[$key]['values'][true] = [
                                    'id' => 1,
                                    'count' => $field == -1 ? 0 : 1,
                                    'label' => __('Yes'),
                                    'type' => "boolean",
                                    'data' => "",
                                    'image' => "",
                                    "position" => 0,
                                ];
                            }
                            if ($field != -1 && isset($this->_attributeOptions[$key])) {
                                $buckets[$key]['values'][$values]['count']++;
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * @param string $storeCode
     * @param int $categoryId
     * @param int $from
     * @param int $size
     * @param string $order
     * @param string $direction
     * @param array $filters
     * @param boolean $loadFilters
     * @param boolean $loadBuckets
     * @param int $layerUpdateSorting
     * @param bool $raw
     * @return array
     * @throws \Exception
     */
    public function categoryListing($storeCode, $categoryId, $from = 0, $size = 9, $order = 'position', $direction = 'asc', $filters = [], $loadFilters = true, $loadBuckets = true, $layerUpdateSorting = 1, $raw = false)
    {

        $start = microtime(true);


        $md5func = "md5";
        $md5 = $md5func($storeCode . $categoryId . $from . $size . $order . $direction . print_r($filters, true) . ($loadFilters ? "1" : "0") . ($loadBuckets ? "1" : "0"));
        $data = $this->_cache->get($md5);
        if ($data) {
            $data['time'] = round((microtime(true) - $start) * 1000);
            $data['cache'] = true;
            return $data;
        }

        // ELS REQUEST
        $params = [
            'from' => $from,
            'body' => [
                'sort' => [],
                'query' => [
                    'function_score' => [
                        'query' => [
                            'bool' => [
                                'filter' => [
                                    [
                                        'terms' => [
                                            'visibility' => [2, 4] // all except not visible individually and search only
                                        ]
                                    ],
                                    [
                                        'terms' => [
                                            'categories_ids' => [$categoryId] // category page => filter by category
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        if (!$this->displayOutofstockProducts && !isset($filters['quantity_and_stock_status_ids'])) {
            $params['body']['query']['function_score']['query']['bool']['filter'][] = [
                'term' => [
                    'quantity_and_stock_status_ids' => 1//true
                ]
            ];
        }


        // add limit to the ES request
        $this->buildLimit($params, $size);
        // add ordering to the ES request

        $this->buildOrder($storeCode, $params, $order, $direction, $categoryId);

        // copy of the ES request without any filter
        $withoutFilterParams = json_decode(json_encode($params), true); // decode(encode) to avoid references variables override ($query)
        // apply the filters to the ES request
        $selectedFilters = []; // selected filters in the layered navigation

        $this->applyFilters($selectedFilters, $filters, $params);

        // execute the request
        $this->__log("PRODUCT: " . json_encode($params));
        $results = $this->_client->query($this->_index, 'product', $params);

        // get the products
        $filteredProducts = $results['hits']['hits'];

        // products matching the current page only
        $slicedProducts = [];
        $options = $this->selectedFiltersToOptions($selectedFilters);

        $this->postProcessProducts($slicedProducts, $filteredProducts, $options, true);

        // PAGING
        if ($this->_compatibility <= 6) {
            $amount = $this->buildPaging($results['hits']['total'], $size, $from);
        } else {
            $amount = $this->buildPaging($results['hits']['total']['value'], $size, $from);
        }

        // FILTERS BUCKETS
        // modify the ES query to retrieve the maximum of products (10k)
        $withoutFilterParams['size'] = 10000;
        $withoutFilterParams['from'] = 0;
        $rawResults = $results;
        $this->__log("PRODUCT: " . json_encode($withoutFilterParams));
        $results = $this->_client->query($this->_index, 'product', $withoutFilterParams);
        $products = $results['hits']['hits'];

        // aggregations of all product attributes values
        if ($loadBuckets) {
            $buckets = $this->buildBuckets($withoutFilterParams, $products, $filters, $categoryId, $layerUpdateSorting);
        } else {
            $buckets = [];
        }

        // use category url ?
        if ($this->useCategoryUrl) {
            foreach ($slicedProducts as $productId => $data) {
                if (isset($data['cat_url'])) {
                    $json = json_decode($data['cat_url'], true);
                    if (isset($json[$categoryId])) {
                        $slicedProducts[$productId]['url'] = $json[$categoryId];
                    }
                }
            }
        }


        // FINAL RESULT
        $data = [
            'products' => $slicedProducts,
            'amount' => $amount,
            'aggregations' => $buckets,
            'selectedFilters' => $loadFilters ? $selectedFilters : [],
            'options' => $options,
            'time' => round((microtime(true) - $start) * 1000)
        ];
        if ($raw) {
            $data['raw'] = $rawResults;
        }
        $this->_cache->put($md5, $data);
        return $data;
    }

    /**
     * @param string $storeCode
     * @param string $searchTerm
     * @param int $from
     * @param int $size
     * @param string $order
     * @param string $direction
     * @param array $filters
     * @param bool $loadFilters
     * @param bool $loadBuckets
     * @param bool $highlightEnabled
     * @param int $layerUpdateSorting
     * @param bool $raw
     * @return array
     * @throws \Exception
     */
    public function searchListing($storeCode, $searchTerm, $from = 0, $size = 9, $order = 'position', $direction = 'asc', $filters = [], $loadFilters = true, $loadBuckets = true, $highlightEnabled = true, $layerUpdateSorting = 1, $raw = false)
    {

        $start = microtime(true);

        $md5func = "md5";
        $md5 = $md5func($storeCode . $searchTerm . $from . $size . $order . $direction . print_r($filters, true) . ($loadFilters ? "1" : "0") . ($loadBuckets ? "1" : "0") . ($highlightEnabled ? "1" : "0"));
        $data = $this->_cache->get($md5);
        if ($data) {
            $data['time'] = round((microtime(true) - $start) * 1000);
            $data['cache'] = true;
            return $data;
        }


        // ELS REQUEST
        $query = [
            'bool' => [
                'filter' => [
                    [
                        'terms' => [
                            'visibility' => [3, 4] // all except not visible individually and catalog only
                        ]
                    ]
                ]
            ]
        ];

        $params = [
            'from' => $from,
            'body' => [
                'sort' => [],
                'query' => &$query
            ]
        ];


        if (!$this->displayOutofstockProducts && !isset($filters['quantity_and_stock_status_ids'])) {
            $params['body']['query']['bool']['filter'][] = [
                'term' => [
                    'quantity_and_stock_status_ids' => 1//true
                ]
            ];
        }

        $type = $this->_config->getValue('types/product');
        $searchFields = $type['search_fields'];
        if ($this->productSearchField != null) {
            $searchFields = array_filter($type['search_fields'], function ($field) {
                return substr($field, 0, strlen($this->productSearchField)) == $this->productSearchField;
            });
        }
        $searchFields = array_values($searchFields);
        $type['search_fields'] = $searchFields;

        $docs = [];

        $images = [];
        $baseImages = [];
        $additionalImage = [];
        $explanation = [];

        if ($searchTerm != '' && !$this->skipConfigurableChildRelation) {
            $tmpParams = $this->build($searchTerm, $type, $storeCode);

            $tmpParams['body']['_source'] = ['manufacturer', 'id', 'sku', 'image', 'base_image', 'additional_image', 'parent_ids', 'prices_' . $this->_customerGroupId, 'visibility'];
            $tmpParams["body"]["explain"] = $this->debug;

            $this->__log("PRODUCT: " . json_encode($tmpParams));
            $response = $this->_client->query($this->_index, 'product', $tmpParams);
            $foundIds = [];

            foreach ($response['hits']['hits'] as $doc) {
                $foundIds[] = $doc['_id'];
            }

            foreach ($response['hits']['hits'] as $doc) {
                $data = $doc['_source'];

                if ($this->debug) {
                    $explanation[$doc['_id']] = $doc['_explanation'];
                }

                if ($this->validateResult($data)) {
                    $docs[$doc['_id']] = $doc['_score'];
                }

                // getting score from the maximum score between the children products
                if (isset($data[Config::PRODUCT_PARENT_IDS])) {
                    foreach ($data[Config::PRODUCT_PARENT_IDS] as $parentId) {
                        //if (!isset($foundIds[$parentId])) continue;
                        if (isset($docs[$parentId])) {
                            $doc['_score'] = max($doc['_score'], $docs[$parentId]);
                        }
                        if ($this->debug) {
                            $explanation[$parentId] = $explanation[$doc['_id']];
                            $explanation[$parentId]['FROM CHILD PRODUCT'] = $doc['_source']['sku'];
                        }
                        $docs[$parentId] = $doc['_score'];

                        if (isset($doc['_source']['image'])) {
                            if (!isset($images[$parentId]) && strpos($doc['_source']['image'], 'placeholder') === false) {
                                $images[$parentId] = $doc['_source']['image'];
                            }
                        }
                        if (isset($doc['_source']['base_image'])) {
                            if (!isset($baseImages[$parentId]) && strpos($doc['_source']['base_image'], 'placeholder') === false) {
                                $baseImages[$parentId] = $doc['_source']['base_image'];
                            }
                        }

                        if (isset($doc['_source']['additional_image'])) {
                            if (!isset($additionalImage[$parentId]) && strpos($doc['_source']['additional_image'], 'placeholder') === false) {
                                $additionalImage[$parentId] = $doc['_source']['additional_image'];
                            }
                        }
                    }
                }
            }


            $ids = [];
            $scores = [];
            $docsNew = [];

            foreach ($docs as $id => $score) {
                $docsNew[] = ['id' => $id, 'score' => $score];
                $ids[$id] = $id;
                $scores[$id] = $score;
            }
            array_multisort($scores, SORT_DESC, $ids, SORT_ASC, $docsNew);
            $docs = [];
            foreach ($docsNew as $doc) {
                $docs[] = $doc['id'];
            }

            $params = [
                'from' => $from,
                'body' => [
                    'sort' => [],
                    'query' => [
                        'function_score' => [
                            'query' => &$query
                        ]
                    ]
                ]
            ];

            $score = count($docs);

            if ($score > 0) {
                if ($this->_compatibility == 2) {
                    $source = "if (doc['sku'].value == \"" . trim($searchTerm) . "\") return 999; else return -ids.indexOf(doc['id'].value.intValue());";
                    $query = ['ids' => ['values' => $docs]];
                    $params['body']['query']['function_score']['script_score']['script']['lang'] = 'groovy';
                    $params['body']['query']['function_score']['script_score']['script']['inline'] = $source;
                    $params['body']['query']['function_score']['script_score']['script']['params']['ids'] = $docs;
                } else {
                    $source = "if (params['_source'] != null && params['_source']['sku'] == \"" . trim($searchTerm) . "\") return 999; else return " . $score . "-params.ids.indexOf(doc['id'].value.intValue());";
                    $params['body']['query']['function_score']['boost_mode'] = "replace";
                    $query['bool']['filter'][] = ['terms' => ['id' => $docs]];
                    $params['body']['query']['function_score']['script_score']['script']['lang'] = 'painless';
                    $params['body']['query']['function_score']['script_score']['script']['inline'] = $source;
                    $params['body']['query']['function_score']['script_score']['script']['params']['ids'] = $docs;
                }
            }
        }

        if ($this->skipConfigurableChildRelation) {
            $docs = [1];
            $params = $this->build($searchTerm, $type, $storeCode);
        }

        if (count($docs)) {
            // add limit to the ES request
            $this->buildLimit($params, $size);
            // add ordering to the ES request
            $this->buildOrder($storeCode, $params, $order, $direction);

            // copy of the ES request without any filter
            $withoutFilterParams = json_decode(json_encode($params), true); // decode(encode) to avoid references variables override ($query)
            // apply the filters to the ES request
            $selectedFilters = []; // selected filters in the layered navigation
            $this->applyFilters($selectedFilters, $filters, $params);

            //$this->addHighlight($params, $searchTerm, $type['search_fields']);

            // execute the request
            if ($this->skipConfigurableChildRelation && isset($params['body']['query']['function_score'])) {
                $params['body']['post_filter']['bool']['must'] = $params['body']['query']['function_score']['query']['bool']['filter'];
                unset($params['body']['query']['function_score']);
                if (empty($params['body']['query'])) {
                    unset($params['body']['query']);
                }
                if (isset($params['body']['post_filter']['terms'])) {
                    $params['body']['post_filter']['bool']['must'][] = ['terms' => $params['body']['post_filter']['terms']];
                    unset($params['body']['post_filter']['terms']);
                }
            }
            $this->__log("PRODUCT: " . json_encode($params));
            $results = $this->_client->query($this->_index, 'product', $params);
            // get the products
            $filteredProducts = $results['hits']['hits'];


//            if ($filteredProducts[0]['_source']['sku'] == trim($searchTerm)) {
//                $filteredProducts = [$filteredProducts[0]];
//            }

            if ($highlightEnabled) {
                $this->postProcess($filteredProducts, $searchTerm);
            }

            // products matching the current page only
            $slicedProducts = [];

            // PAGING
            if ($this->_compatibility <= 6) {
                $amount = $this->buildPaging($results['hits']['total'], $size, $from);
            } else { // 7
                $amount = $this->buildPaging($results['hits']['total']['value'], $size, $from);
            }

            // FILTERS BUCKETS
            if ($loadBuckets) {
                // modify the ES query to retrieve the maximum of products (10k)
                $withoutFilterParams['size'] = 10000;
                $withoutFilterParams['from'] = 0;

                $rawResults = $results;

                $this->__log("PRODUCT: " . json_encode($withoutFilterParams));
                $results = $this->_client->query($this->_index, 'product', $withoutFilterParams);
                $products = $results['hits']['hits'];
                // aggregations of all product attributes values
                $buckets = $this->buildBuckets($withoutFilterParams, $products, $filters, '-1', $layerUpdateSorting);
            } else {
                $buckets = [];
            }


            $options = $this->selectedFiltersToOptions($selectedFilters);
            $this->postProcessProducts($slicedProducts, $filteredProducts, $options, false);

            if ($this->debug) {
                foreach ($slicedProducts as $key => $product) {
                    $slicedProducts[$key]['explanation'] = $explanation[$product['id']] ?? "";
                }
            }

            // images from child
            if (!$this->skipConfigurableChildRelation && !$this->_config->getValue('display_parent_image')) {
                if ($this->htmlMode) {
                    $newSlicedProducts = [];
                    foreach ($slicedProducts as $key => $product) {
                        if (isset($images[$product['id']]) && $images[$product['id']] != null) {
                            $newSlicedProducts[$key] = [
                                'id' => $product['id'],
                                'name' => $product['name'],
                                'image' => $images[$product['id']],
                            ];
                        } else {
                            $newSlicedProducts[$key] = [
                                'id' => $product['id'],
                                'name' => $product['name'],
                                'image' => "",
                            ];
                        }
                    }
                    $slicedProducts = $newSlicedProducts;
                } else {
                    foreach ($slicedProducts as $key => $product) {
                        if (isset($images[$product['id']]) && $images[$product['id']] != null) {
                            $slicedProducts[$key]['image'] = $images[$product['id']];
                        }
                        if (isset($baseImages[$product['id']]) && $baseImages[$product['id']] != null) {
                            $slicedProducts[$key]['base_image'] = $baseImages[$product['id']];
                        }
                        if (isset($additionalImage[$product['id']]) && $additionalImage[$product['id']] != null) {
                            $slicedProducts[$key]['additional_image'] = $additionalImage[$product['id']];
                        }
                    }
                }
            }

            // FINAL RESULT

            $time = round((microtime(true) - $start) * 1000);
            $data = [
                //'scores' => $scores,
                'synonyms' => $this->_synonyms,
                'products' => $slicedProducts,
                'amount' => $amount,
                'aggregations' => $buckets,
                'selectedFilters' => $loadFilters ? $selectedFilters : [],
                'options' => $options,
                'time' => $time
            ];

            if ($raw) {
                $data['raw'] = $rawResults;
            }

            $this->_cache->put($md5, $data);
            return $data;
        } else {
            $time = round((microtime(true) - $start) * 1000);

            $data = ['synonyms' => $this->_synonyms,
                'products' => [],
                'amount' => $this->buildPaging(0, $size, $from),
                'aggregations' => [],
                'selectedFilters' => [],
                'options' => [],
                'time' => $time];
            if ($raw) {
                $data['raw'] = [];
            }

            return $data;
        }
    }

    public function addStats($data)
    {

        $term = $data['term'];

        foreach ($data as $key => $value) {
            if (isset($value['count'])) {
                $this->_client->addStats([
                    'term' => trim($term),
                    'type' => $key,
                    'nbResults' => $value['count'],
                    'time' => $value['time'],
                    'datetime' => time() * 1000,
                    'source' => $data['source'],
                    'searchField' => $data['searchField'],
                ]);
            }
        }

    }

    /* ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ */
    /*                        DEBUG UTILITIES                        */
    /* ~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~ */

    /**
     * @param string $q
     * @param array $type
     * @return array
     */
    public function build($q, $type, $storeCode)
    {
        $q = strtolower($q);
        $q = $this->removeToSmallQuery($q);

        $queries = [];

        $params = [
            'from' => 0,
            'size' => 10000,
            'body' => [
                'query' => [
                    'bool' => [
                        'should' => &$queries,

                    ],
                ],
            ],
        ];

        if ($this->skipConfigurableChildRelation) {
            $params['body']['post_filter'] = [
                'terms' => [
                    'visibility' => [3, 4] // all except not visible individually and catalog only
                ]
            ];
        }


        $this->_synonyms = $this->_synonymsHelper->buildSynonymsPhrases($q, $storeCode);

        $searchFields = $type['search_fields'];
        foreach ($this->_synonyms as $phrase) {
            $queries[]['multi_match'] = [
                'query' => $phrase,
                'type' => 'cross_fields',
                'fields' => $searchFields,
                'lenient' => true, // ignore bad format exception
                'operator' => $this->_config->getQueryOperator(),
            ];
        }
        array_walk($searchFields, function (&$field) {
            $field = preg_replace('/\^[0-9]+$/', '', $field);
        });

        $attributes = json_decode($type['attributes'], true);
        foreach ($attributes as $attribute => $info) {
            if (in_array($attribute, $searchFields)) {
                if (!isset($info['f']) || in_array($info['f'], ['price'])) {
                    continue;
                }
                if ($info['fu'] != -1) {
                    foreach ($this->_synonyms as $phrase) {
                        $queries[]['match'][$attribute] = [
                            'query' => $phrase,
                            'operator' => "AND",
                            'fuzziness' => $info['fu'],
                        ];
                    }
                }
            }
        }

        // $queries[] = ["regexp" => [ "sku" => [ "value" => ".*$q.*" ] ] ];

        return $params;
    }

    /**
     * @param string $q
     * @return string
     */
    public function removeToSmallQuery($q)
    {
        $minQueryLength = $this->_config->getValue('min_query_length');
        $splitted = explode(' ', $q);
        foreach ($splitted as $i => $split) {
            if (strlen(trim($split)) >= $minQueryLength) {
                $splitted[$i] = $split;
            } else {
                $splitted[$i] = '';
            }
        }
        return implode(' ', array_filter($splitted));
    }

    /**
     * @param array $data
     * @param bool $catalog
     * @return bool
     */
    public function validateResult(array $data, $catalog = false)
    {
        return /*isset($data[Config::PRODUCT_PRICES . "_" . $this->_customerGroupId]) && */
            isset($data['visibility']) && ($catalog ? ($data['visibility'] >= 2) : ($data['visibility'] >= 3));
    }

    /**
     * @param array $results
     * @param string $searchTerm
     */
    public function postProcess(&$results, $searchTerm)
    {
        $terms = array_filter(explode(" ", str_replace("|", " ", $searchTerm)));

        foreach ($results as $key => $result) {
            foreach ($result['_source'] as $field => $values) {
                if (strpos($field, 'image') === false && strpos($field, 'identifier') === false && strpos($field, 'url') === false && !in_array($field, ['type_id'])) {
                    if (is_string($values)) {
                        if ($field === "name") {
                            $results[$key]['_source'][$field . "_no_highlight"] = $values;
                        }
                        $pattern = '/(' . str_replace(["(", ")", ".", "]", "[", "/"], ["\\(", "\\)", "\\.", "\\]", "\\[", "\\/"], implode("|", $terms)) . ')+/i';
                        $matches = [];
                        preg_match_all($pattern, $values, $matches, PREG_OFFSET_CAPTURE);
                        if (count($matches[0])) {
                            $matchTerms = array_reverse($matches[0]);
                            foreach ($matchTerms as $match) {
                                $term = $match[0];
                                $length = strlen($term);
                                $offset = $match[1];
                                $values = substr_replace($values, "<span class='highlight wyomind-secondary-bgcolor'>" . $term . '</span>', $offset, $length);
                            }
                        }
                        $results[$key]['_source'][$field] = $values;
                    }
                }
            }
        }
    }

    /**
     * @param $attributeCode
     * @return array
     */
    public function getAttributeOptions($attributeCode)
    {
        $options = [];
        if (isset($this->_attributeOptions[$attributeCode])) {
            foreach ($this->_attributeOptions[$attributeCode] as $id => $info) {
                if (isset($info['label'])) {
                    $options[$id] = [
                        'label' => $this->formatFilter($info['label'])
                    ];
                }
            }
        }
        return $options;
    }
}
