<?php

namespace Econsor\UpdateChildAttributes\Block\Adminhtml\Form\Field\Select;

use Econsor\UpdateChildAttributes\Model\Config\Source\AttributeSource;
use Magento\Framework\View\Element\Context;

class AttributeSelect extends AbstractFieldArraySelect
{
    /**
     * @var AttributeSource
     */
    protected $attributeSource;

    /**
     * AppointmentAttributeSelect constructor.
     * @param Context $context
     * @param AttributeSource $attributeSource
     * @param array $data
     */
    public function __construct(
        Context $context,
        AttributeSource $attributeSource,
        array $data = []
    )
    {
        parent::__construct($context, $data);
        $this->attributeSource = $attributeSource;
    }

    /**
     * @return array
     */
    public function getOptions()
    {
        return $this->attributeSource->toOptionArray();
    }
}
