<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Plugin\Config\Model;

use Magento\Config\Model\Config as ModelConfig;
use Magento\Framework\Message\ManagerInterface;
use Magento\Store\Model\StoreManagerInterface;
use Wyomind\ElasticsearchCore\Elasticsearch\ClientBuilder;
use Wyomind\ElasticsearchCore\Helper\Config as HelperConfig;
use Wyomind\ElasticsearchCore\Helper\Data;
use Wyomind\ElasticsearchCore\Helper\Log;
/**
 * Class Config
 * @package Wyomind\ElasticsearchCore\Plugin\Config\Model
 */
class Config
{
    public $messageManager = null;
    public $storeManager = null;
    public $configHelper = null;
    public $_logHelper = null;
    public $_dataHelper = null;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    /**
     * Check the value of the configuration before saving them
     * @param ModelConfig $subject
     */
    public function beforeSave($subject)
    {
        $groups = $subject->getGroups();
        $storeId = $subject->getStore();
        if ($storeId == null) {
            $storeId = 0;
        }
        if ($groups != null) {
            foreach ($groups as $groupId => $groupData) {
                $groupPath = $subject->getSection() . '/' . $groupId;
                if ($groupPath === 'wyomind_elasticsearchcore/configuration') {
                    if (isset($groupData['fields']['servers']['value'])) {
                        // automatically retrieve the ES server version
                        $hosts = explode(',', $groupData['fields']['servers']['value']);
                        foreach ($hosts as $host) {
                            $serverVersion = '';
                            $compatibility = 6;
                            $serverStatus = 0;
                            $client = ClientBuilder::create()->setHosts([$host])->build();
                            try {
                                $info = $client->info(['client' => ['verify' => false, 'connect_timeout' => 5]]);
                                $versionArray = explode('.', $info['version']['number']);
                                $version = array_shift($versionArray);
                                $serverVersion = "elasticsearch-" . $info['version']['number'];
                                // compatibility for OpenSearch
                                if (isset($info['version']['distribution']) && $info['version']['distribution'] == 'opensearch') {
                                    $versionArray = explode('.', $info['version']['minimum_wire_compatibility_version']);
                                    $version = 7;
                                    // array_shift($versionArray);
                                    $serverVersion = "opensearch-" . $info['version']['number'];
                                    $serverVersion .= " [compatible elasticsearch " . $version . "]";
                                }
                                if (in_array($version, [2, 5, 6, 7, 8])) {
                                    $compatibility = $version;
                                    if ($compatibility == 8) {
                                        $compatibility = 7;
                                    }
                                    $serverStatus = 1;
                                    $message = __('Elasticsearch server version found: ') . $serverVersion;
                                    $this->messageManager->addSuccess($message);
                                } else {
                                    $message = __('Elasticsearch server version found not compatible: ') . $serverVersion;
                                    $this->messageManager->addError($message);
                                }
                            } catch (\Exception $e) {
                                $message = __('Cannot find the Elasticsearch server version: ') . $e->getMessage();
                                $message .= "<br/><a href='https://www.elastic.co/guide/en/elasticsearch/reference/current/install-elasticsearch.html' target='_blank'>How to install Elasticsearch?</a>";
                                $this->messageManager->addError($message);
                            }
                            $groups[$groupId]['fields']['server_version']['value'] = $serverVersion;
                            $groups[$groupId]['fields']['compatibility']['value'] = $compatibility;
                            $groups[$groupId]['fields']['elasticsearch_server_status']['value'] = $serverStatus;
                            $subject->setGroups($groups);
                        }
                    }
                }
            }
        }
    }
    /**
     * @param $subject
     */
    public function afterSave($subject)
    {
        $groups = $subject->getGroups();
        if ($groups != null) {
            foreach ($groups as $groupId => $groupData) {
                $groupPath = $subject->getSection() . '/' . $groupId;
                if ($subject->getSection() === 'wyomind_elasticsearchcore' || $groupPath === 'wyomind_elasticsearchcore/settings' || $groupPath === 'wyomind_elasticsearchautocomplete/settings' || $groupPath === 'wyomind_elasticsearchmultifacetedautocomplete/settings' || $groupPath === 'wyomind_elasticsearchlayerednavigation/settings') {
                    if ($subject->getStore() == 0) {
                        foreach ($this->storeManager->getStores() as $store) {
                            $this->configHelper->updateCanUseModulesInLayout([], $store->getId());
                        }
                    } else {
                        $this->configHelper->updateCanUseModulesInLayout([], $subject->getStore());
                    }
                }
            }
        }
    }
}