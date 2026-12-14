<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Model\System\Message;

use Wyomind\ElasticsearchCore\Model\Index;
class Notification implements \Magento\Framework\Notification\MessageInterface
{
    /**
     * Message identity
     */
    const MESSAGE_IDENTITY = 'wyomind_elasticsearchcore_notification';
    /**
     * @var boolean
     */
    public $_warnings = 0;
    /**
     * @var string
     */
    public $_content = '';
    public $_cacheManager = null;
    public $_urlBuilder = null;
    public $_storeManager = null;
    public $_configHelper = null;
    /**
     * @var \Wyomind\ElasticsearchCore\Helper\IndexerFactory
     */
    protected $_indexerHelperFactory = null;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        /** @delegation off */
        \Wyomind\ElasticsearchCore\Helper\IndexerFactory $indexerHelperFactory
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->_indexerHelperFactory = $indexerHelperFactory;
    }
    /**
     * Retrieve unique system message identity
     * @return string
     */
    public function getIdentity()
    {
        return self::MESSAGE_IDENTITY;
    }
    /**
     * Check whether the system message should be shown
     * @return bool
     */
    public function isDisplayed()
    {
        $this->checkNotifications();
        return $this->_warnings > 0;
    }
    public function checkNotifications()
    {
        $html = '';
        // PHP elasticsearch library not installed
        if (false === class_exists('\\GuzzleHttp\\Ring\\Core')) {
            $this->_warnings++;
            $html .= '<div><b> Wyomind ElasticsearchCore</b><br/>' . __('The PHP library RingPHP is not installed. <br/> Please run composer require guzzlehttp/ringphp.') . '</div><br/>';
        }
        // Server failed notifications
        if ($this->_configHelper->isServerStatusBackendNotificationEnabled()) {
            $content = '';
            foreach ($this->_storeManager->getStores() as $store) {
                $storeId = $store->getStoreId();
                if (0 == $this->_configHelper->getServerStatus($storeId)) {
                    $this->_warnings++;
                    $storeCode = $store->getCode();
                    $storeName = $store->getName();
                    $servers = $this->_configHelper->getStoreConfig(\Wyomind\ElasticsearchCore\Helper\Config::XML_PATH_CORE_SERVERS, $storeId);
                    $serverVersion = $this->_configHelper->getServerVersion();
                    $configContent = $this->_configHelper->getServerStatusBackendNotificationContent();
                    $content .= str_replace(['{{store_id}}', '{{code}}', '{{name}}', '{{server_version}}', '{{servers}}'], [$storeId, $storeCode, $storeName, $serverVersion, $servers], $configContent) . '<br/>';
                }
            }
            if ('' !== $content) {
                $subject = $this->_configHelper->getServerStatusBackendNotificationSubject();
                $html .= '<div><b>' . $subject . '</b><br/>' . $content . __('Please check your configuration and the log file var/log/Wyomind_ElasticsearchCore_Server_Status.log.') . '</div><br/>';
            }
        }
        $indexers = $this->_indexerHelperFactory->create()->getAllIndexers();
        // indexers need to be run
        foreach ($indexers as $indexer) {
            if (1 != $indexer->getReindexed() && $this->_configHelper->getStoreConfig("wyomind_elasticsearchcore/types/" . $indexer->getType() . "/enable")) {
                $this->_warnings++;
                $html .= '<div><b> Wyomind ElasticsearchCore</b><br/>' . $indexer->getName() . __(' index needs to be reindexed. <br/> Please run bin/magento wyomind:elasticsearchcore:indexer:reindex -i ' . $indexer->getType()) . '<br/>' . __('or go to <a href="' . $this->_urlBuilder->getUrl(\Wyomind\ElasticsearchCore\Helper\Url::MANAGE_INDEXES) . '">System > Wyomind > Elasticsearch Core > Manage Indexes</a>') . '</div><br/>';
            }
        }
        // indexers invalidated
        foreach ($indexers as $indexer) {
            if ($indexer->getStatus() == Index::INVALIDATED && $this->_configHelper->getStoreConfig("wyomind_elasticsearchcore/types/" . $indexer->getType() . "/enable")) {
                $this->_warnings++;
                $html .= '<div><b> Wyomind ElasticsearchCore</b><br/>' . $indexer->getName() . __(' index has been invalidated. <br/> Please run bin/magento wyomind:elasticsearchcore:indexer:reindex -i ' . $indexer->getType()) . '<br/>' . __('or go to <a href="' . $this->_urlBuilder->getUrl(\Wyomind\ElasticsearchCore\Helper\Url::MANAGE_INDEXES) . '">System > Wyomind > Elasticsearch Core > Manage Indexes</a>') . '</div><br/>';
            }
        }
        $this->_content = $html;
    }
    /**
     * Retrieve system message text
     * @return string
     */
    public function getText()
    {
        return $this->_content;
    }
    /**
     * Retrieve system message severity
     * Possible default system message types:
     *  - MessageInterface::SEVERITY_CRITICAL
     *  - MessageInterface::SEVERITY_MAJOR
     *  - MessageInterface::SEVERITY_MINOR
     *  - MessageInterface::SEVERITY_NOTICE
     *
     * @return int
     */
    public function getSeverity()
    {
        return self::SEVERITY_MAJOR;
    }
}