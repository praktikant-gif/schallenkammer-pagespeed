<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Model\ResourceModel\Category\Attribute\CollectionFactory;
use Magento\Eav\Model\Config;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Wyomind\ElasticsearchCore\Helper\Attribute;
class CategoryAttributes extends AbstractAttributes
{
    public $_eavConfig = null;
    public $_attributeCollectionFactory = null;
    protected $typeId = "category";
    protected $requiredAttributes = ["name", "url_key", "meta_title", "description"];
    protected $ignoredAttributes = ["custom_layout_update", ""];
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        /** @delegation off */
        Context $context,
        /** @delegation off */
        array $data = []
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($wyomind, $context);
    }
    public function getAttributes()
    {
        $entityType = $this->_eavConfig->getEntityType('catalog_category');
        $collection = $this->_attributeCollectionFactory->create();
        $collection->setEntityTypeFilter($entityType->getEntityTypeId())->addFieldToFilter('source_model', [['neq' => 'eav/entity_attribute_source_boolean'], ['null' => true]])->addFieldToFilter(['frontend_input', 'is_searchable'], [['in' => ['text', 'textarea']], '1'])->addFieldToFilter('backend_type', ['nin' => ['static', 'decimal']])->getSelect()->order('frontend_input asc');
        foreach ($collection as $attribute) {
            if ($attribute->getFrontendLabel() && !in_array($attribute->getAttributeCode(), $this->ignoredAttributes)) {
                $tmp[] = [
                    //"attribute_id" => $attribute->getAttributeId(),
                    "code" => $attribute->getAttributeCode(),
                    "label" => $attribute->getDefaultFrontendLabel(),
                    "backend_type" => $attribute->getBackendType(),
                    "frontend_input_label" => Attribute::typeTranslation[$attribute->getFrontendInput()],
                    "frontend_input" => $attribute->getFrontendInput(),
                ];
            }
        }
        return $tmp;
    }
}