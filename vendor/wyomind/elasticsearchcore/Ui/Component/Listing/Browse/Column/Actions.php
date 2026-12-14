<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Ui\Component\Listing\Browse\Column;

use Magento\Cms\Block\Adminhtml\Page\Grid\Renderer\Action\UrlBuilder;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\Session;
/**
 * Class Actions
 * @package Wyomind\ElasticsearchCore\Ui\Component\Listing\Browse\Column
 */
class Actions extends Column
{
    public $_urlBuilder;
    public $_indexerHelper = null;
    public $_sessionHelper = null;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        /** @delegation off */
        array $components = [],
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }
    /**
     * Prepare Data Source
     * @param array $dataSource
     * @return array
     */
    public function prepareDataSource(array $dataSource)
    {
        list($type, $indice, $store, $storeId) = $this->_sessionHelper->getBrowseData();
        if (isset($dataSource['data']['items'])) {
            $index = $this->_indexerHelper->getIndexer($type);
            foreach ($dataSource['data']['items'] as &$item) {
                $name = $this->getData('name');
                $item[$name]['raw'] = ['href' => "javascript:void(require(['elasticsearchcore_browse'], function (browse) { browse.raw('" . $this->_urlBuilder->getUrl(\Wyomind\ElasticsearchCore\Helper\Url::RAW_DATA_URL, ['indice' => $indice, 'store' => $store, 'storeId' => $storeId, 'type' => $type, 'id' => $item['id']]) . "'); }))", 'label' => __('Raw data'), 'hidden' => false];
                $index->getBrowseActions($item, $name);
            }
        }
        return $dataSource;
    }
}