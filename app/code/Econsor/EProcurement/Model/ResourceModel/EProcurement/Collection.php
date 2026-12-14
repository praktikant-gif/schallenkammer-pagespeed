<?php

namespace Econsor\EProcurement\Model\ResourceModel\EProcurement;

use Econsor\EProcurement\Model\EProcurement as Model;
use Econsor\EProcurement\Model\ResourceModel\EProcurement as ResourceModel;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

class Collection extends AbstractCollection
{
    /**
     * @var string
     */
    protected $_eventPrefix = 'e_procurement_collection';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init(Model::class, ResourceModel::class);
    }
}
