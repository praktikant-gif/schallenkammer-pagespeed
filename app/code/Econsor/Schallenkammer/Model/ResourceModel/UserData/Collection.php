<?php
namespace Econsor\Schallenkammer\Model\ResourceModel\UserData;

use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;
use Econsor\Schallenkammer\Model\UserData as Model;
use Econsor\Schallenkammer\Model\ResourceModel\UserData as ResourceModel;

class Collection extends AbstractCollection
{
    protected function _construct()
    {
        $this->_init(Model::class, ResourceModel::class);
    }
}