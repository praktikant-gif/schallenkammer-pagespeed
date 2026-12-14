<?php

namespace Econsor\UpdateChildAttributes\Block\Adminhtml\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;
use Econsor\UpdateChildAttributes\Block\Adminhtml\Form\Field\Select\AttributeSelect;
use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Html\Select;

class AttributeColumns extends AbstractFieldArray
{
    /**
     * @return \Magento\Framework\View\Element\BlockInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    protected function getAttributeSelect()
    {
        $select = $this->getLayout()->createBlock(
            AttributeSelect::class,
            '',
            ['data' => ['is_render_to_js_template' => true]]
        );
        $select->setClass('appointment_attribute_select');
        return $select;
    }

    /**
     * Prepare rendering the new field by adding all the needed columns
     */
    protected function _prepareToRender()
    {
        $this->addColumn('attribute_code', ['label' => __('Valuecode (Set an attribute code to get dynamic product values)'), 'class' => 'required-entry']);
        $this->addColumn('selector', ['label' => __('Selector'), 'class' => 'required-entry']);
        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add Attribute');
    }

    /**
     * Prepare existing row data object
     *
     * @param DataObject $row
     *
     * @return void
     */
    protected function _prepareArrayRow(DataObject $row)
    {
        foreach (array_keys($row->getData()) as $columnCode) {
            if (isset($this->_columns[$columnCode])) {
                $column = $this->_columns[$columnCode];
                if (isset($column["renderer"]) && $column["renderer"] instanceof Select) {
                    $options['option_' . $column["renderer"]->calcOptionHash($row->getData($columnCode))] = 'selected="selected"';
                }
            }
        }
        if (!empty($options)) {
            $row->setData('option_extra_attrs', $options);
        }
    }
}
