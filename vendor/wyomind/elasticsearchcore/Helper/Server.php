<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Wyomind\ElasticsearchCore\Model\Client;
/**
 * Class CheckElasticsearchServerStatus
 */
class Server
{
    public $_configHelper = null;
    public $_logHelper = null;
    public $_jsonConfigHelper = null;
    public $_client = null;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    /**
     * @param string $storeId
     * @param null $code
     * @return string
     */
    public function updateServerCron($storeId = '0', $code = null)
    {
        return $this->updateServer($storeId, $code, true);
    }
    /**
     * Update the server status, version and compatibility
     * @param string $storeId
     * @param string $code
     * @return string
     */
    public function updateServer($storeId = '0', $code = null, $isCron = false)
    {
        $output = '';
        $serverVersion = '';
        $compatibility = 6;
        $serverStatus = 0;
        $this->_client->init($storeId);
        $cleanCache = false;
        try {
            $info = $this->_client->info(['client' => ['verify' => false, 'connect_timeout' => 5]]);
            $versionArray = explode('.', $info['version']['number']);
            $version = array_shift($versionArray);
            $serverVersion = "elasticsearch-" . $info['version']['number'];
            // compatibility for OpenSearch
            if (isset($info['version']['distribution']) && $info['version']['distribution'] == 'opensearch') {
                $versionArray = explode('.', $info['version']['minimum_wire_compatibility_version']);
                $version = 7;
                $serverVersion = "opensearch-" . $info['version']['number'];
                $serverVersion .= " [compatible elasticsearch " . $version . "]";
            }
            if (in_array($version, [2, 5, 6, 7, 8])) {
                $compatibility = $version;
                if ($compatibility == 8) {
                    $compatibility = 7;
                }
                $serverStatus = 1;
                $message = __('Server version found: ') . $serverVersion;
                $output .= "<comment>" . $message . "</comment>";
            } else {
                $message = __('Server version found not compatible: ') . $serverVersion;
                $output .= "<error>" . $message . "</error>";
            }
        } catch (\Exception $e) {
            $message = __('Cannot find the Elasticsearch/Opensearch server version: ') . $e->getMessage();
            $output .= "<error>" . $message . "</error>";
        }
        $this->_logHelper->serverLog($storeId, $message, $serverStatus, $serverVersion, $compatibility);
        $oldServerVersion = $this->_configHelper->getServerVersion($storeId);
        if ($oldServerVersion != $serverVersion) {
            $this->_configHelper->setServerVersion($serverVersion, $storeId, false);
            $cleanCache = true;
        }
        $oldCompatibility = $this->_configHelper->getCompatibility($storeId);
        if ($oldCompatibility != $compatibility) {
            $this->_configHelper->setCompatibility($compatibility, $storeId, false);
            $cleanCache = true;
        }
        $oldServerStatus = $this->_configHelper->getServerStatus($storeId);
        if ($oldServerStatus != $serverStatus) {
            $this->_configHelper->setServerStatus($serverStatus, $storeId, false);
            $cleanCache = true;
        }
        if ($oldServerStatus != $serverStatus) {
            $cleanCache |= $this->_configHelper->updateCanUseModulesInLayout([], $storeId, false, $serverStatus);
            $cleanCache = true;
        }
        if ($cleanCache) {
            $this->_configHelper->cleanCache();
        }
        $jsonConfigParameters = ['server_version' => $serverVersion, 'compatibility' => $compatibility, 'elasticsearch_server_status' => $serverStatus];
        if ($cleanCache) {
            $this->_jsonConfigHelper->saveConfig($code, $jsonConfigParameters);
        }
        if ($isCron) {
            return false;
        }
        return $output;
    }
}