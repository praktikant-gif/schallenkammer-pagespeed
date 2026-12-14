<?php
namespace Econsor\Schallenkammer\Model\Webforms;
use Econsor\Schallenkammer\Model\Webforms\ResourceModel\Values as ResourceModel;

class Values extends \Magento\Framework\Model\AbstractModel
{
    /**
     * @return void
     */
    protected function _construct()
    {
        $this->_init(ResourceModel::class);
    }
}
