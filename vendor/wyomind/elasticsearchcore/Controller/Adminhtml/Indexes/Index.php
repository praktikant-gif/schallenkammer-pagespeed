<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Controller\Adminhtml\Indexes;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Message\ManagerInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Wyomind\ElasticsearchCore\Helper\Data;

/**
 * @package Wyomind\ElasticsearchCore\Controller\Adminhtml\Indexes
 */
class Index extends Action
{
    /**
     * Authorization level of a basic admin session
     * @see _isAllowed()
     */
    const ADMIN_RESOURCE = 'Wyomind_ElasticsearchCore::indexer';

    /**
     * @var PageFactory|null
     */
    public $resultPageFactory = null;

    /**
     * @var ManagerInterface|null
     */
    public $messageManager = null;

    /**
     * @var null|Data
     */
    public $dataHelper = null;

    /**
     * Index constructor.
     * @param Context $context
     * @param PageFactory $resultPageFactory
     * @param Data $dataHelper
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory,
        Data $dataHelper
    ) {
    
        $this->resultPageFactory = $resultPageFactory;
        $this->messageManager = $context->getMessageManager();
        $this->dataHelper = $dataHelper;
        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|ResultInterface|Page
     */
    public function execute()
    {

        $message = $this->dataHelper->getNotificationMessage();
        if ($message != "") {
            $this->messageManager->addNotice($this->dataHelper->getNotificationMessage());
        }

        $resultPage = $this->resultPageFactory->create();
        $resultPage->setActiveMenu('Magento_Backend::system');
        $resultPage->getConfig()->getTitle()->prepend(__('Wyomind > Elasticsearch Core > Indexes'));
        return $resultPage;
    }
}
