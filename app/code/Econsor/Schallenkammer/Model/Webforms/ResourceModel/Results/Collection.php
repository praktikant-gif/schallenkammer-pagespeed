<?php

namespace Econsor\Schallenkammer\Model\Webforms\ResourceModel\Results;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Econsor\Schallenkammer\Model\Webforms\Results as Model;
use Econsor\Schallenkammer\Model\Webforms\ResourceModel\Results as ResourceModel;

class Collection extends AbstractCollection
{
    /**
     * @return void
     */
    protected function _construct()
    {
        parent::_construct();
        $this->_init(
            Model::class,
            ResourceModel::class);
    }
}
