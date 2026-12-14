<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Plugin\Config\Model\Config\Structure;

use Magento\Config\Model\Config\Structure\Data as ConfigStructureData;
use Magento\Framework\App\Request\Http;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Message\ManagerInterface;
use Wyomind\ElasticsearchCore\Helper\Data as HelperData;
use Wyomind\ElasticsearchCore\Helper\IndexerFactory;

/**
 * Class Data
 * @package Wyomind\ElasticsearchCore\Plugin\Config\Model\Config\Structure
 * 
 */
class Data
{
    /**
     * @var ManagerInterface|null
     */
    public $messageManager = null;
    /**
     * @var null|HelperData
     */
    public $dataHelper = null;
    /**
     * @var Http|null
     */
    public $request = null;
    /**
     * @var IndexerFactory
     */
    protected $_indexerHelperFactory = null;

    /**
     * @param IndexerFactory $indexerHelperFactory
     * @param ManagerInterface $messageManager
     * @param HelperData $dataHelper
     * @param RequestInterface $request
     */
    public function __construct(
        IndexerFactory $indexerHelperFactory,
        ManagerInterface $messageManager,
        HelperData $dataHelper,
        RequestInterface $request
    ) {
    
        $this->_indexerHelperFactory = $indexerHelperFactory;
        $this->messageManager = $messageManager;
        $this->dataHelper = $dataHelper;
        $this->request = $request;
    }

    /**
     * Add dynamic types settings group
     *
     * @param ConfigStructureData $subject
     * @param array $config
     * @return array
     */
    public function beforeMerge(ConfigStructureData $subject, array $config)
    {
        if (stripos($this->request->getUriString(), "section/wyomind_elasticsearch") !== false) {
            $message = $this->dataHelper->getNotificationMessage();
            if ($message != "") {
                $this->messageManager->addNotice($message);
            }
        }

        if (isset($config['config']['system'])) {
            if (isset($config['config']['system']['sections']['wyomind_elasticsearchcore'])) {
                $config['config']['system']['sections']['wyomind_elasticsearchcore']['children']['types'] = $this->_indexerHelperFactory->create()->getDynamicTypes();
                $children = $config['config']['system']['sections']['wyomind_elasticsearchcore']['children'];
                uasort($children, function ($a, $b) {
                    return $a['sortOrder'] > $b['sortOrder'] ? 1: -1;
                });
                $config['config']['system']['sections']['wyomind_elasticsearchcore']['children'] = $children;
            }
        }


        return [$config];
    }
}
