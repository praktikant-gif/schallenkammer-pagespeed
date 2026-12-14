<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Ui\Component\Listing\Indexes\Column;

use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Wyomind\ElasticsearchCore\Helper\Url;
/**
 * Class Actions
 * @package Wyomind\ElasticsearchCore\Ui\Component\Listing\Indexes\Column
 */
class Actions extends Column
{
    public $_urlBuilder;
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
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                $name = $this->getData('name');
                if (isset($item['indexer_id'])) {
                    $item[$name]['flush'] = ['href' => $this->_urlBuilder->getUrl(Url::FLUSH_URL, ['indexer_id' => $item['indexer_id']]), 'label' => __('Flush'), 'confirm' => ['title' => __('Flush'), 'message' => __("Are you sure you want to flush the index <b>%1</b> now?", $item['indexer_id'])]];
                    $item[$name]['run'] = ['href' => $this->_urlBuilder->getUrl(Url::RUN_URL, ['indexer_id' => $item['indexer_id']]), 'label' => __('Run'), 'confirm' => ['title' => __('Run'), 'message' => __("Are you sure you want to run the index <b>%1</b> now?", $item['indexer_id'])]];
                    $item[$name]['run_as_cron'] = ['href' => $this->_urlBuilder->getUrl(Url::RUN_AS_CRON_URL, ['indexer_id' => $item['indexer_id']]), 'label' => __('Run via cron'), 'confirm' => ['title' => __('Run via cron'), 'message' => __("Are you sure you want to schedule a run of the index <b>%1</b> now?", $item['indexer_id'])]];
                    if ($item['schedule_status_back'] > 0) {
                        $item[$name]['run_backlog'] = ['href' => $this->_urlBuilder->getUrl(Url::RUN_BACKLOG_URL, ['indexer_id' => $item['indexer_id']]), 'label' => __('Run backlog'), 'confirm' => ['title' => __('Run backlog'), 'message' => __("Are you sure you want to process the entities in the <b>%1</b> backlog now?", $item['indexer_id'])]];
                    }
                }
            }
        }
        return $dataSource;
    }
}