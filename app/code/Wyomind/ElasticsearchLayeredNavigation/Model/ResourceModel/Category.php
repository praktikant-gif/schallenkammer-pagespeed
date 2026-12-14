<?php

/**
 * Copyright © 2019 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchLayeredNavigation\Model\ResourceModel;

use Magento\Framework\App\ResourceConnection;
use Wyomind\ElasticsearchLayeredNavigation\Helper\Config;
class Category
{
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind)
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
    }
    /**
     * @return array
     */
    public function searchCategoryId($requestPath, $storeId)
    {
        $connection = $this->resourceConnection->getConnection();
        $ur = $this->resourceConnection->getTableName('url_rewrite');
        $cce = $this->resourceConnection->getTableName('catalog_category_entity');
        $ccei = $this->resourceConnection->getTableName('catalog_category_entity_int');
        $ccev = $this->resourceConnection->getTableName('catalog_category_entity_varchar');
        $ea = $this->resourceConnection->getTableName('eav_attribute');
        //        $sql = 'SELECT ur.entity_id, ur.request_path, ifnull(ccei2.value,ccei.value) as is_active FROM ' . $ur . ' ur'
        //            . ' LEFT JOIN ' . $cce . ' cce on ur.entity_id = cce.entity_id'
        //            . ' LEFT JOIN ' . $ccei . ' ccei on ur.entity_id = ccei.entity_id and ccei.attribute_id = (SELECT attribute_id FROM ' . $ea . ' WHERE `attribute_code` = "is_active" and entity_type_id=3) and ccei.store_id = 0'
        //            . ' LEFT JOIN ' . $ccei . ' ccei2 on ur.entity_id = ccei2.entity_id and ccei.attribute_id = (SELECT attribute_id FROM ' . $ea . ' WHERE `attribute_code` = "is_active" and entity_type_id=3) and ccei.store_id = ' . $storeId
        //            . ' WHERE "' . $requestPath . '" LIKE CONCAT(ur.request_path, "/%") and ur.store_id = "' . $storeId . '"'
        //            . ' AND ur.entity_type="category"'
        //            . ' ORDER BY cce.level desc'
        //            . ' LIMIT 1';
        $sql = 'SELECT ur.entity_id, ur.request_path, ifnull(ccei2.value,ccei.value) as is_active, ifnull(ccev2.value,ccev.value) as display_mode FROM ' . $ur . ' ur' . ' LEFT JOIN ' . $cce . ' cce on ur.entity_id = cce.entity_id' . ' LEFT JOIN ' . $ccei . ' ccei on ur.entity_id = ccei.entity_id and ccei.attribute_id = (SELECT attribute_id FROM ' . $ea . ' WHERE `attribute_code` = "is_active" and entity_type_id=3) and ccei.store_id = 0' . ' LEFT JOIN ' . $ccei . ' ccei2 on ur.entity_id = ccei2.entity_id and ccei.attribute_id = (SELECT attribute_id FROM ' . $ea . ' WHERE `attribute_code` = "is_active" and entity_type_id=3) and ccei.store_id = ' . $storeId . ' LEFT JOIN ' . $ccev . ' ccev on     ur.entity_id = ccev.entity_id and ccev.attribute_id = (SELECT attribute_id FROM ' . $ea . ' WHERE `attribute_code` = "display_mode" and entity_type_id=3) and ccei.store_id = 0' . ' LEFT JOIN ' . $ccev . ' ccev2 on ur.entity_id = ccev2.entity_id and ccev.attribute_id = (SELECT attribute_id FROM ' . $ea . ' WHERE `attribute_code` = "display_mode" and entity_type_id=3) and ccei.store_id = ' . $storeId . ' WHERE ("' . $requestPath . '" LIKE CONCAT(REPLACE(ur.request_path, ".html", ""), "/%") OR "' . $requestPath . '" = ur.request_path) AND ur.store_id = ' . $storeId . ' AND ur.entity_type="category"' . ' ORDER BY cce.level desc' . ' LIMIT 1';
        $row = $connection->fetchRow($sql);
        return $row;
    }
}