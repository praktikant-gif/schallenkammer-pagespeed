<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Controller\Adminhtml\Indexes;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Stdlib\DateTime\DateTime;
use Magento\Store\Model\StoreManagerInterface;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\Progress;
use Wyomind\ElasticsearchCore\Helper\Url;
use Wyomind\ElasticsearchCore\Model\Adapter;
use Wyomind\ElasticsearchCore\Model\Index;
use Wyomind\Framework\Helper\Progress as FrameworkProgress;

/**
 * @package Wyomind\ElasticsearchCore\Controller\Adminhtml\Indexes
 */
class Flush extends Action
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
     * @var StoreManagerInterface
     */
    protected $_storeManager = null;

    /**
     * @var Indexer|null
     */
    protected $_indexerHelper = null;

    /**
     * @var Adapter
     */
    protected $_adapter = null;

    /**
     * @var Progress
     */
    protected $_progressHelper;
    /**
     * @var DateTime
     */
    protected $_coreDate;
    /**
     * @var Index
     */
    protected $_indexModel;

    /**
     * Flush constructor.
     * @param Context $context
     * @param StoreManagerInterface $storeManager
     * @param Indexer $indexerHelper
     * @param Index $indexModel
     * @param Adapter $adapter
     * @param DateTime $coreDate
     */
    public function __construct(
        Context $context,
        StoreManagerInterface $storeManager,
        Indexer $indexerHelper,
        Index $indexModel,
        Adapter $adapter,
        DateTime $coreDate
    ) {
    
        $this->_resultRedirectFactory = $context->getResultRedirectFactory();
        $this->_storeManager = $storeManager;
        $this->_indexerHelper = $indexerHelper;
        $this->_adapter = $adapter;
        $this->_progressHelper = $context->getObjectManager()->create('\Wyomind\ElasticsearchCore\Helper\Progress');
        parent::__construct($context);
        $this->_coreDate = $coreDate;
        $this->_indexModel = $indexModel;
    }

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     * @throws \Exception
     */
    public function execute()
    {

        if (php_sapi_name() != "cli") {
            session_write_close();
        }


        $indexerId = $this->getRequest()->getParam('indexer_id');

        $this->_progressHelper->startObservingProgress(true, $indexerId, $indexerId);

        $stores = $this->_storeManager->getStores();
        $counter = 0;
        foreach ($stores as $store) {
            $this->_progressHelper->log(__("Flushing index '%1'", $indexerId), true, FrameworkProgress::PROCESSING, $counter / count($stores) * 100);
            $counter++;
            $this->_adapter->deleteDocs($indexerId, $store->getStoreId(), []);
        }

        $this->messageManager->addSuccess(__('The indexer ' . $indexerId . ' has been flushed'));

        $result = $this->_resultRedirectFactory->create()->setPath(Url::MANAGE_INDEXES);

        $this->_progressHelper->log(__("'%1' index has been flushed", $indexerId), true, FrameworkProgress::SUCCEEDED, 100);
        $this->_progressHelper->stopObservingProgress();

        $index = $this->_indexModel->loadByIndexerId($indexerId);
        $datetime = $this->_coreDate->date('Y-m-d H:i:s', $this->_coreDate->gmtTimestamp());
        $index->setLastIndexDate($datetime);
        $index->setReindexed(0);
        $index->setStatus(Index::VALID);
        $index->save();

        return $result;
    }
}
