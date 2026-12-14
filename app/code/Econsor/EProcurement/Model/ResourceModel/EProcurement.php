<?php

namespace Econsor\EProcurement\Model\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class EProcurement extends AbstractDb
{
    /**
     * @var string
     */
    protected $_eventPrefix = 'e_procurement_resource_model';

    /**
     * @inheritdoc
     */
    protected function _construct()
    {
        $this->_init('e_procurement_entries', 'entity_id');
        $this->_useIsObjectNew = true;
    }
}
