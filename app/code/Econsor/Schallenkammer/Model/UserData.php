<?php
namespace Econsor\Schallenkammer\Model;

use Magento\Framework\Model\AbstractModel;

class UserData extends AbstractModel
{
    protected function _construct()
    {
        $this->_init(ResourceModel\UserData::class);
    }

    public function getAcceptedConditions()
    {
        return $this->getData('accepted_conditions');
    }

    public function setAcceptedConditions($accepted)
    {
        return $this->setData('accepted_conditions', $accepted);
    }

    public function setUpdatedAt($updatedAt)
    {
        return $this->setData('updated_at', $updatedAt);
    }

    public function setCreatedAt($createdAt)
    {
        return $this->setData('created_at', $createdAt);
    }
}