<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Framework\App\Request\Http;
/**
 * Class Session
 * @package Wyomind\ElasticsearchCore\Helper
 */
class Session
{
    public $_request = null;
    public $_indexerHelper = null;
    public function __construct(\Wyomind\ElasticsearchCore\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    /**
     * @return array
     */
    public function getBrowseData()
    {
        $indice = $this->_request->getParam('indice');
        $type = $this->_request->getParam('type');
        $store = $this->_request->getParam('store');
        $storeId = $this->_request->getParam('storeId');
        if ($indice == null) {
            $referrer = $this->_request->getServerValue("HTTP_REFERER");
            $params = explode('/', $referrer);
            $typeIndex = array_search("type", $params);
            if ($typeIndex !== false) {
                $type = $params[$typeIndex + 1];
                $indice = $params[$typeIndex + 3];
                $store = $params[$typeIndex + 5];
                $storeId = $params[$typeIndex + 7];
            }
        }
        if ($indice == null) {
            $indiceInfo = $this->_indexerHelper->getFirstIndice();
            $indice = $indiceInfo['indice'];
            $type = $indiceInfo['type'];
            $store = $indiceInfo['storeCode'];
            $storeId = $indiceInfo['storeId'];
        }
        return [$type, $indice, $store, $storeId];
    }
}