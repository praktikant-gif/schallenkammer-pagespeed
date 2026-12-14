<?php
namespace Econsor\Schallenkammer\Model\Webforms\ResourceModel;

use Magento\Framework\Model\ResourceModel\Db\AbstractDb;

class Values extends AbstractDb
{
    /**
     * @return void
     */
    protected function _construct()
    {
        $this->_init("webforms_results_values", "id");
    }
}
