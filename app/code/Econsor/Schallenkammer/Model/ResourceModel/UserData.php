<?php
namespace Econsor\Schallenkammer\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class UserData extends AbstractDb
{
    protected function _construct()
    {
        $this->_init('econsor_user_data', 'entity_id');
    }
}