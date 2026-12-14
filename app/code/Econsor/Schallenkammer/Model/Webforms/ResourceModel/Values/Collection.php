<?php

namespace Econsor\Schallenkammer\Model\Webforms\ResourceModel\Values;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Econsor\Schallenkammer\Model\Webforms\Values as Model;
use Econsor\Schallenkammer\Model\Webforms\ResourceModel\Values as ResourceModel;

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
