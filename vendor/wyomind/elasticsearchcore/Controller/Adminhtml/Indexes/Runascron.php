<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Controller\Adminhtml\Indexes;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Backend\Model\Auth;
use Magento\Cron\Model\ResourceModel\Schedule\Collection;
use Magento\Cron\Model\ResourceModel\Schedule\CollectionFactory;
use Magento\Cron\Model\ScheduleFactory;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\Url;

/**
 * Class Run
 */
class Runascron extends Action
{
    /**
     * Authorization level of a basic admin session
     * @see _isAllowed()
     */
    const ADMIN_RESOURCE = 'Wyomind_ElasticsearchCore::indexer';

    /**
     * @var RedirectFactory|null
     */
    protected $_resultRedirectFactory = null;

    /**
     * @var DateTime
     */
    protected $dateTime;
    /**
     * @var Collection
     */
    protected $taskCollectionFactory;
    /**
     * @var ScheduleFactory
     */
    protected $scheduleFactory;
    /**
     * @var Auth
     */
    protected $auth;

    /**
     * Run constructor.
     * @param Context $context
     * @param Indexer $indexerHelper
     * @param DateTime $dateTime
     * @param Collection $taskCollectionFactory
     * @param ScheduleFactory $scheduleFactory
     * @param Auth $auth
     */
    public function __construct(
        Context $context,
        DateTime $dateTime,
        CollectionFactory $taskCollectionFactory,
        ScheduleFactory $scheduleFactory
    ) {
    
        $this->_resultRedirectFactory = $context->getResultRedirectFactory();
        $this->dateTime = $dateTime;
        $this->taskCollectionFactory = $taskCollectionFactory;
        $this->scheduleFactory = $scheduleFactory;
        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {


        $indexerId = $this->getRequest()->getParam('indexer_id');

        /** @var Collection $taskCollection */
        $taskCollection = $this->taskCollectionFactory->create();
        $taskCollection->addFieldToFilter('job_code', ['eq' => 'elasticsearchcore_reindex_' . $indexerId]);
        $taskCollection->setOrder('scheduled_at', 'desc');
        $nextSchedule = $taskCollection->getFirstItem();
        $nowPlusOne = $this->dateTime->gmtDate("Y-m-d H:i", time() + 60);
        $nowPlusOneLocale = $this->dateTime->date("Y-m-d H:i", time() + 60 + $this->dateTime->getGmtOffset('seconds'));
        $next = $this->dateTime->gmtDate("Y-m-d H:i", time());

        if ($nextSchedule->getData("scheduled_at")) {
            $next = date('Y-m-d H:i', strtotime($nextSchedule->getData("scheduled_at")));
        }

        if ($nowPlusOne !== $next) {
            $schedule = $this->scheduleFactory->create();
            $schedule->addData([
                "job_code" => 'elasticsearchcore_reindex',
                "messages" => $indexerId,
                "status" => "pending",
                "created_at" => $this->dateTime->gmtDate("Y-m-d H:i:s"),
                "scheduled_at" => $nowPlusOne . ":00"
            ]);
            $schedule->save();
        }

        $this->messageManager->addSuccess(__('The indexer ' . $indexerId . ' has been scheduled.'));
        $result = $this->_resultRedirectFactory->create()->setPath(Url::MANAGE_INDEXES);

        return $result;
    }
}
