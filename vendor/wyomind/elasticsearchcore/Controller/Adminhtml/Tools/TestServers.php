<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Controller\Adminhtml\Tools;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Json\Helper\Data;
use Wyomind\ElasticsearchCore\Elasticsearch\ClientBuilder;

/**
 * Class Test
 */
class TestServers extends Action
{
    /**
     * Authorization level of a basic admin session
     * @see _isAllowed()
     */
    const ADMIN_RESOURCE = 'Wyomind_ElasticsearchCore::main';

    /**
     * @var Data
     */
    protected $_jsonHelper = null;

    /**
     * @param Context $context
     * @param Data $jsonHelper
     */
    public function __construct(
        Context $context,
        Data $jsonHelper
    ) {
    
        parent::__construct($context);
        $this->_jsonHelper = $jsonHelper;
    }

    /**
     * @return ResponseInterface|ResultInterface
     */
    public function execute()
    {
        $warnings = [];
        $hosts = explode(',', $this->getRequest()->getParam('servers'));
        foreach ($hosts as $host) {
            $client = ClientBuilder::create()->setHosts([$host])->build();
            try {
                $warnings[] = ['host' => $host, 'data' => $client->info(['client' => ['verify' => false, 'connect_timeout' => 5]])];
            } catch (\Exception $e) {
                $warnings[] = ['host' => $host, 'error' => $e->getMessage() . "<br/><br/><a target='_blank' href='https://www.elastic.co/guide/en/elasticsearch/reference/current/install-elasticsearch.html'>How to install Elasticsearch?</a>"];
            }
        }

        return $this->getResponse()->representJson($this->_jsonHelper->jsonEncode($warnings));
    }
}
