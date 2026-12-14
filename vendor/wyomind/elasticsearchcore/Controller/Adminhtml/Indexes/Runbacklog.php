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
use Magento\Framework\Controller\ResultInterface;
use Wyomind\ElasticsearchCore\Helper\Indexer;
use Wyomind\ElasticsearchCore\Helper\Url;

/**
 * Class Run
 */
class Runbacklog extends Action
{
    /**
     * Authorization level of a basic admin session
     * @see _isAllowed()
     */
    const ADMIN_RESOURCE = 'Wyomind_ElasticsearchCore::indexer';

    /**
     * @var \Magento\Framework\Controller\Result\RedirectFactory|null
     */
    protected $_resultRedirectFactory = null;

    /**
     * @var Indexer|null
     */
    protected $_indexerHelper = null;

    /**
     * Run constructor.
     * @param Context $context
     * @param Indexer $indexerHelper
     */
    public function __construct(
        Context $context,
        Indexer $indexerHelper
    ) {
    
        $this->_resultRedirectFactory = $context->getResultRedirectFactory();
        $this->_indexerHelper = $indexerHelper;
        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|Redirect|ResultInterface
     */
    public function execute()
    {

        if (php_sapi_name() != "cli") {
            session_write_close();
        }

        $indexerId = $this->getRequest()->getParam('indexer_id');

        $indexer = $this->_indexerHelper->getIndexer($indexerId);
        $indexer->runBacklog();
        $result = $this->_resultRedirectFactory->create()->setPath(Url::MANAGE_INDEXES);

        return $result;
    }
}
