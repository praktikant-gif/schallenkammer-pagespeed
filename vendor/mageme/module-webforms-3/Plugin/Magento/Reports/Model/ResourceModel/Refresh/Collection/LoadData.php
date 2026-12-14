<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Plugin\Magento\Reports\Model\ResourceModel\Refresh\Collection;

use Exception;
use MageMe\WebForms\Helper\StatisticsHelper;
use Magento\Framework\Data\Collection\EntityFactoryInterface;
use Magento\Framework\DataObject;
use Magento\Reports\Model\ResourceModel\Refresh\Collection;

class LoadData extends \Magento\Framework\Data\Collection
{
    /**
     * @var StatisticsHelper
     */
    private $statisticsHelper;

    public function __construct(EntityFactoryInterface $entityFactory, StatisticsHelper $statisticsHelper)
    {
        parent::__construct($entityFactory);
        $this->statisticsHelper = $statisticsHelper;
    }

    /**
     * @throws Exception
     * @noinspection PhpUnusedParameterInspection
     */
    public function afterLoadData(Collection $collection, Collection $result, bool $printQuery = false, bool $logQuery = false): Collection
    {
        if (!count($this->_items)) {
            $data = [
                [
                    'id' => 'webform_statistics',
                    'report' => __('WebForms Statistics'),
                    'comment' => __('WebForms Statistics'),
                    'updated_at' => $this->statisticsHelper->getUpdatedDate()
                ],
            ];
            foreach ($data as $value) {
                $item = new DataObject();
                $item->setData($value);
                $this->addItem($item);
                $result->addItem($item);
            }
        }
        return $result;
    }

}
