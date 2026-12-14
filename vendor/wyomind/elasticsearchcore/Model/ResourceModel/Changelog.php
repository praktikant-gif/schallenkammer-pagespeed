<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Changelog extends AbstractDb
{
    protected function _construct()
    {
        $this->_init('wyomind_elasticsearchcore_cl', 'id');
    }
}
