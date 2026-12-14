<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

define('DS', DIRECTORY_SEPARATOR);
define('BP', __DIR__);

// uncomment this line if issue with Mageplaza UltimateSEO
//define('VENDOR_PATH', BP. DS. 'app/etc/vendor_path.php');

require BP . DS . 'vendor' . DS . 'autoload.php';


header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, post-check=0, pre-check=0');
header('Pragma: no-cache');

$enableDebugMode = 0;
$result = [];

$params = filter_input_array(INPUT_POST);
$get = filter_input_array(INPUT_GET);
if (is_array($get)) {
    $params = array_merge($params, filter_input_array(INPUT_GET));
}


try {
    $loadSelectedFilters = !isset($params['loadSelectedFilters']) || $params['loadSelectedFilters'] == 'true';
    $loadAggregations = isset($params['loadAggregations']) && ($params['loadAggregations'] == 'true' || $params['loadAggregations'] == 1);
    $debug = isset($params['debug']) && $params['debug'] == 'true';
    $highlightEnabled = isset($params['highlightEnabled']) && $params['highlightEnabled'] == 'true';
    $eaHighlightEnabled = isset($params['eaHighlightEnabled']) && $params['eaHighlightEnabled'] == 'true';
    $layerUpdateSorting = $params['layerUpdateSorting'] ?? 1;
    $customerGroupId = $params['customerGroupId'] ?? 0;
    $from = $params['from'] ?? 0;
    $size = $params['size'] ?? 10;
    $filters = $params['filters'] ?? [];
    $storeCode = $params['store'] ?? "";
    $searchField = $params['searchField'] ?? "";
    $callback = $params['callback'] ?? "";
    $action = $params['action'] ?? null;
    $eaConfig = $params['eaConfig'] ?? null;
    $ea = $params['ea'] ?? null;
    $aggs = $params['aggs'] ?? null;
    $ids = $params['ids'] ?? null;
    $elsln = $params['elsln'] ?? null;
    $suggest = $params['suggest'] ?? null;
    $didyoumean = $params['didyoumean'] ?? null;
    $categoryId = $params['categoryId'] ?? null;
    $order = $params['order'] ?? null;
    $direction = $params['direction'] ?? null;
    $searchTerm = $params['searchTerm'] ?? null;
    $quickorder = $params['quickorder'] ?? null;

    if ($searchTerm) {
        $searchTerm = str_replace("-", " ", $searchTerm);
    }

    try {
        $config = new \Wyomind\ElasticsearchCore\Helper\Autocomplete\Config($storeCode);
        $config->getData();
    } catch (\Exception $e) {
        throw $e;
    }


    if (isset($searchTerm)) {
        $searchTerm = strtolower(trim($searchTerm));
    }

    $configData = $config->getData();

    $client = new \Wyomind\ElasticsearchCore\Model\Client($config);
    $client->init($storeCode);

    $cache = new \Wyomind\ElasticsearchCore\Helper\Cache\FileSystem();
    $synonymsHelper = new \Wyomind\ElasticsearchCore\Helper\Synonyms();


    $requester = new \Wyomind\ElasticsearchCore\Helper\Requester($client, $config, $cache, $synonymsHelper);


    if (isset($action) && $action == "stats") {
        $requester->addStats($params);
        $result = "";
    } else {
        $displayOutofstockProducts = $configData['display_outofstock_products'];
        $requester->setDisplayOutofstockProducts($displayOutofstockProducts);
        $useCategoryUrl = $configData['use_category_url'];
        $requester->setUseCategoryUrl($useCategoryUrl);

        if ($searchField != "") {
            $requester->setProductSearchField($searchField);
        }

        $requester->setDebug($debug);

        // enable this for not searching on simple products not visible
        // individually (or not searchable) and return their parent
        $requester->setSkipConfigurableChildRelation(false);

        // SmartAutocomplete
        if (isset($eaConfig) && isset($ea) && $ea === 'true') {
            $highlightEnabled = $eaConfig['general']['enable_highlight'];
            foreach (array_keys($configData['types']) as $type) {
                if ($type == 'product' && $eaConfig['product']['enable_autocomplete']) {
                    $products = $requester->getProducts($storeCode, $customerGroupId, -1, $searchTerm, 0, $eaConfig['product']['autocomplete_limit'], 'score', 'desc', [], false, false, $highlightEnabled, 0);
                    if ($products['amount']['total'] == 0) {
                        $count = 0;
                    } else {
                        $count = $products['amount']['total'];
                    }
                    $result['product'] = ['docs' => $products['products'], 'count' => $count, 'time' => $products['time']];
                } elseif ($configData['types'][$type]['enable'] && $eaConfig[$type]['enable_autocomplete']) {
                    $result[$type] = $requester->searchByType($storeCode, $type, $searchTerm, $eaConfig[$type]['autocomplete_limit'], $highlightEnabled);
                }
            }
            if ($eaConfig['didyoumean']['enable_autocomplete']) {
                $suggests = $requester->getSuggestions($storeCode, $searchTerm, $eaConfig['didyoumean']['autocomplete_limit']);
                $result['suggest'] = $suggests;
            }
        } elseif (isset($quickorder) && $quickorder === 'true') {
            // Quick Order
            $products = $requester->getProducts($storeCode, $customerGroupId, -1, $searchTerm, 0, $size, 'score', 'desc', $filters, false, false, false);
            $result = $callback . "(" . str_replace("'", "&#39;", json_encode($products['products'])) . ")";
        } else {
            // MultifacetedAutocomplete
            // LayeredNavigation


            if (isset($aggs)) {
                $requester->setBucketsToBuild(array_unique($aggs));
            }

            if (isset($ids)) {
                if (!is_array($ids)) {
                    $ids = explode(',', $ids);
                }
                $result = $requester->getProducts($storeCode, $customerGroupId, $categoryId, $searchTerm, $from, $size, $order, $direction, $filters, $loadSelectedFilters, $loadAggregations, $highlightEnabled, $layerUpdateSorting, false, $ids);
            } else {
                $result = $requester->getProducts($storeCode, $customerGroupId, $categoryId, $searchTerm, $from, $size, $order, $direction, $filters, $loadSelectedFilters, $loadAggregations, $highlightEnabled, $layerUpdateSorting);
            }


            if (isset($elsln) && $elsln === "true") { // Elasticsearch Layered Navigation


                if (isset($suggest) && $suggest === "true") {
                    $result['suggest'] = $requester->getSuggestions($storeCode, $searchTerm, 1);
                }

                foreach (array_keys($configData['types']) as $type) {
                    if ($configData['types'][$type]['enable'] && isset($params[$type]) && $params[$type] != null && $params[$type] === "true") {
                        $limit = $type . "Limit";
                        if (!isset($params[$limit])) {
                            $params[$limit] = 5;
                        }
                        $result[$type] = $requester->searchByType($storeCode, $type, $searchTerm, $params[$limit], $eaHighlightEnabled);
                    }
                }
            } else { // Elasticsearch Multifaceted Autocomplete
                if (isset($didyoumean)) {
                    $suggest = $didyoumean;
                }
                if (isset($eaConfig) && $eaConfig != "" && $eaConfig['didyoumean']['enable_autocomplete'] && isset($params['suggest']) && $params['suggest'] != null && $params['suggest'] === "true") {
                    $result['suggest'] = $requester->getSuggestions($storeCode, $searchTerm, $eaConfig['didyoumean']['autocomplete_limit']);
                }
                foreach (array_keys($configData['types']) as $type) {
                    if (isset($eaConfig) && $eaConfig != "" && $configData['types'][$type]['enable'] && $eaConfig[$type]['enable_autocomplete'] && isset($params[$type]) && $params[$type] != null && $params[$type] === "true") {
                        $limit = $type . "Limit";
                        $result[$type] = $requester->searchByType($storeCode, $type, $searchTerm, $eaConfig[$type]['autocomplete_limit'], $eaHighlightEnabled);
                    }
                }
            }
        }
    }

    if (is_array($result)) {
        foreach (array_keys($configData['types']) as $type) {
            if (isset($eaConfig) && $eaConfig != "" && $configData['types'][$type]['enable'] && $eaConfig[$type]['enable_autocomplete']) {
                if (isset($configData['types'][$type]['elasticphp_class'])) {
                    $modifierClass = $configData['types'][$type]['elasticphp_class'];
                    $modifier = new $modifierClass();
                    $modifier->execute($result, $configData['types'][$type]);
                }
            }
        }
        $result = json_encode($result);
    }
} catch (\Throwable $e) {
    $result = $e->getMessage();
}


printf("%s", $result);
