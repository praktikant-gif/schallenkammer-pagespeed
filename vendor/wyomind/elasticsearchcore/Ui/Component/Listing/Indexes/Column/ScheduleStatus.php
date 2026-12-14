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
class ScheduleStatus extends Column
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
                    $scheduleStatus = $item[$this->getData('name')];
                    $item[$this->getData('name') . '_back'] = $scheduleStatus;
                    $deletion = $item[$this->getData('name') . '_delete'];
                    $update = $item[$this->getData('name') . '_update'];
                    $waiting = $item[$this->getData('name') . '_waiting'];
                    $tooltip = "<table><tr><td>" . $deletion . "</td><td>" . __(" deletion%1", $deletion > 1 ? 's' : '') . "</td></tr>";
                    $tooltip .= "<tr><td>" . $update . "</td><td>" . __(" update%1", $update > 1 ? 's' : '') . "</td></tr>";
                    $tooltip .= "<tr><td>" . $waiting . "</td><td>" . __(" waiting for indexers to run") . "</td></tr></table>";
                    if ($update + $deletion + $waiting == 0) {
                        $item[$this->getData('name')] = "<span class='tooltip grid-severity-notice updater'>" . "<span>" . $tooltip . "</span></span> ";
                    } else {
                        $item[$this->getData('name')] = "<span class='tooltip grid-severity-minor updater'>" . "<span>" . $tooltip . "</span></span> ";
                    }
                }
            }
        }
        return $dataSource;
    }
}