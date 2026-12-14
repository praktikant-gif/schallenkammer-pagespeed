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

namespace MageMe\WebForms\Model\ResourceModel\Report;

use MageMe\WebForms\Api\Data\StatisticsInterface;
use MageMe\WebForms\Helper\StatisticsHelper;
use MageMe\WebForms\Model\ResourceModel\Statistics;
use Magento\Framework\Model\ResourceModel\Db\Context;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Framework\Stdlib\DateTime\Timezone\Validator;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Reports\Model\FlagFactory;
use Magento\Sales\Model\ResourceModel\Report\AbstractReport;
use Psr\Log\LoggerInterface;

class StatisticsReport extends AbstractReport
{
    /**
     * @var StatisticsHelper
     */
    private $statisticsHelper;

    /**
     * @param StatisticsHelper $statisticsHelper
     * @param Context $context
     * @param LoggerInterface $logger
     * @param TimezoneInterface $localeDate
     * @param FlagFactory $reportsFlagFactory
     * @param Validator $timezoneValidator
     * @param DateTime $dateTime
     * @param $connectionName
     */
    public function __construct(
        StatisticsHelper  $statisticsHelper,
        Context           $context,
        LoggerInterface   $logger,
        TimezoneInterface $localeDate,
        FlagFactory       $reportsFlagFactory,
        Validator         $timezoneValidator,
        DateTime          $dateTime,
                          $connectionName = null
    ) {
        parent::__construct($context, $logger, $localeDate, $reportsFlagFactory, $timezoneValidator, $dateTime,
            $connectionName);
        $this->statisticsHelper = $statisticsHelper;
    }

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init(Statistics::DB_TABLE, StatisticsInterface::ID);
    }

    /**
     * @param $from
     * @param $to
     * @return $this
     * @noinspection PhpUnusedParameterInspection
     */
    public function aggregate($from = null, $to = null): StatisticsReport
    {
        $this->statisticsHelper->calculateFormStatistics();
        return $this;
    }
}