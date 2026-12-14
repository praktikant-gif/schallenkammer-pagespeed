<?php

namespace Econsor\Schallenkammer\Model\Webforms\ResourceModel\Files;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Econsor\Schallenkammer\Model\Webforms\Files as Model;
use Econsor\Schallenkammer\Model\Webforms\ResourceModel\Files as ResourceModel;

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
