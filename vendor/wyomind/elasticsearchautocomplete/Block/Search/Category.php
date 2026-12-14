<?php

/**
 * Copyright © 2018 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchAutocomplete\Block\Search;

/**
 * Display the categories search results in the search results page
 * @package Wyomind\ElasticsearchAutocomplete\Block\Search
 */
class Category extends \Magento\Framework\View\Element\Template
{
    /**
     * @var \Magento\Search\Model\QueryFactory
     */
    protected $queryFactory = null;
    public $configHelper = null;
    public $dataHelper;
    public function __construct(
        \Wyomind\ElasticsearchAutocomplete\Helper\Delegate $wyomind,
        \Magento\Framework\View\Element\Template\Context $context,
        \Magento\Search\Model\QueryFactory $queryFactory,
        /** @delegation off */
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->queryFactory = $queryFactory;
        parent::__construct($context, $data);
    }
    public function getDataHelper()
    {
        return $this->dataHelper;
    }
    public function getConfigHelper()
    {
        return $this->configHelper;
    }
    /**
     * Get the categories list matching the search term
     * @param string $storeCode the store code
     * @return array the list of categories
     */
    public function getCategoryCollection($storeCode)
    {
        try {
            $config = new \Wyomind\ElasticsearchCore\Helper\Autocomplete\Config($storeCode);
            $config->getData();
        } catch (\Exception $e) {
            return [];
        }
        $client = new \Wyomind\ElasticsearchCore\Model\Client($config, new \Psr\Log\NullLogger());
        $client->init($storeCode);
        $cache = new \Wyomind\ElasticsearchCore\Helper\Cache\FileSystem();
        $synonymsHelper = new \Wyomind\ElasticsearchCore\Helper\Synonyms();
        $requester = new \Wyomind\ElasticsearchCore\Helper\Requester($client, $config, $cache, $synonymsHelper);
        $query = $this->queryFactory->get();
        $collection = $requester->searchByType($storeCode, "category", $query->getQueryText(), $this->getLimit(), $this->configHelper->isHighlightEnabled());
        return $collection['docs'];
    }
    /**
     * Get the number of categories to display
     * @return int the limit of categories to display
     */
    public function getLimit()
    {
        return $this->configHelper->getCategoryPageSearchLimit();
    }
    public function _toHtml()
    {
        if (!$this->_scopeConfig->isSetFlag('wyomind_elasticsearchautocomplete/settings/category/enable_search')) {
            return '';
        }
        return parent::_toHtml();
    }
}