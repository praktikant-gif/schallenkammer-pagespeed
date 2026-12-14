<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Ui\Component\Listing\Indexes\Column;

use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Wyomind\ElasticsearchCore\Model\Index;
class Status extends Column
{
    public $indexModel;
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
    public function prepareDataSource(array $dataSource)
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                if (isset($item[$this->getData('name')])) {
                    $status = $item[$this->getData('name')];
                    if ($status == 0) {
                        $type = $item['indexer_id'];
                        $index = $this->indexModel->loadByIndexerId($type);
                        if ($index->getReindexed() == 0) {
                            $item[$this->getData('name')] = "<span class='tooltip grid-severity-major updater'>" . "<span> " . __('Reindex required') . "</span></span> ";
                        } else {
                            $item[$this->getData('name')] = "<span class='tooltip grid-severity-" . Index::statusSeverity[$status] . " updater'>" . "<span> " . __(Index::statusLabel[$status]) . "</span></span> ";
                        }
                    } else {
                        $item[$this->getData('name')] = "<span class='tooltip grid-severity-" . Index::statusSeverity[$status] . " updater'>" . "<span> " . __(Index::statusLabel[$status]) . "</span></span> ";
                    }
                }
            }
        }
        return $dataSource;
    }
}