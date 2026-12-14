<?php

namespace Econsor\UpdateChildAttributes\Block\Adminhtml\Form\Field\Select;

use Magento\Framework\View\Element\Html\Select;

class AbstractFieldArraySelect extends Select
{
    /**
     * @param string $id
     */
    public function setInputId($id)
    {
        $this->setId($id);
        return $this;
    }

    /**
     * @param $name
     */
    public function setInputName($name)
    {
        $this->setName($name);
        return $this;
    }
}
