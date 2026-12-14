<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Controller\Adminhtml\Browse;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\View\Result\PageFactory;
use Wyomind\ElasticsearchCore\Helper\Autocomplete\Config;
use Wyomind\ElasticsearchCore\Model\Client;

/**
 * Class Raw
 */
class Raw extends Action
{
    /**
     * Authorization level of a basic admin session
     * @see _isAllowed()
     */
    const ADMIN_RESOURCE = 'Wyomind_ElasticsearchCore::browse';

    /**
     * @var PageFactory|null
     */
    public $resultPageFactory = null;

    /**
     * Raw constructor
     * @param Context $context
     * @param PageFactory $resultPageFactory
     */
    public function __construct(
        Context $context,
        PageFactory $resultPageFactory
    ) {
    
        $this->resultPageFactory = $resultPageFactory;
        parent::__construct($context);
    }

    /**
     * @return ResponseInterface|ResultInterface
     * @throws \Exception
     */
    public function execute()
    {
        return $this->getResponse()->representJson($this->getJsonData());
    }

    /**
     * @return string
     * @throws \Exception
     */
    public function getJsonData()
    {
        $indice = $this->getRequest()->getParam('indice');
        $storeCode = $this->getRequest()->getParam('store');
        $storeId = $this->getRequest()->getParam('storeId');
        $type = $this->getRequest()->getParam('type');
        $docId = $this->getRequest()->getParam('id');

        $config = new Config($storeCode);
        $config->getData();
        $client = new Client($config);
        $client->init($storeId);
        $data = $client->getByIds([$indice], $type, [$docId]);

        return json_encode($data['docs'][0], JSON_PRETTY_PRINT);
    }
}
