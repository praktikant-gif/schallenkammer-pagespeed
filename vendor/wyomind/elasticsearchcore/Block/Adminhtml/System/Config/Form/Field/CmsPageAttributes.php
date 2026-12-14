<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Backend\Block\Template\Context;
use Magento\Cms\Model\ResourceModel\Page;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Wyomind\ElasticsearchCore\Helper\Attribute;
class CmsPageAttributes extends AbstractAttributes
{
    public $_pageResource = null;
    protected $requiredAttributes = ["title", "content", "identifier"];
    protected $ignoredAttributes = ["layout_update_xml", "layout_update_selected", "page_layout"];
    protected $typeId = "cms";
    protected $allowedTypes = ['char', 'varchar', 'tinytext', 'text', 'mediumtext', 'longtext'];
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
        $tableInfo = $this->_pageResource->getConnection()->describeTable($this->_pageResource->getMainTable());
        foreach ($tableInfo as $field => $info) {
            if (in_array($info['DATA_TYPE'], $this->allowedTypes) && !in_array($field, $this->ignoredAttributes) && substr($field, 0, 7) !== 'custom_') {
                $tmp[] = [
                    //"attribute_id" => $attribute->getAttributeId(),
                    "code" => $field,
                    "label" => ucwords(strtr($field, '_-', '  ')),
                    "backend_type" => "text",
                    "frontend_input" => "text",
                    "frontend_input_label" => Attribute::typeTranslation["text"],
                ];
            }
        }
        //usort($tmp, [$this, 'cmpAttributes']);
        return $tmp;
    }
}