<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Model;

use Magento\Framework\Model\AbstractModel;

class Changelog extends AbstractModel
{

    const ID = "id";
    const ENTITY_TYPE = "entity_type";
    const ENTITY_ID = "entity_id";
    const CREATED_AT = "created_at";
    const EVENT = 'event';

    protected function _construct()
    {
        $this->_init('Wyomind\ElasticsearchCore\Model\ResourceModel\Changelog');
    }
}
