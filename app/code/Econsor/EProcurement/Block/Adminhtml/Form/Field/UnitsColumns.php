<?php

namespace Econsor\EProcurement\Block\Adminhtml\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;

class UnitsColumns extends AbstractFieldArray
{
    /**
     * Prepare rendering the new field by adding all the needed columns
     */
    protected function _prepareToRender()
    {
        $this->addColumn('measurement_unit', ['label' => __('Units in Formica XE'), 'class' => 'required-entry']);
        $this->addColumn('iso_code', ['label' => __('ISO-Code'), 'class' => 'required-entry']);
        $this->addColumn('description', ['label' => __('description'), 'class' => 'required-entry']);
        $this->addColumn('description_en', ['label' => __('description-EN') , 'class' => 'required-entry']);
        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add Unit');
    }
}
