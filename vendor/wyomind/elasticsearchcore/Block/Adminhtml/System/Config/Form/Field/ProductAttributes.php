<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Block\Adminhtml\System\Config\Form\Field;

use Magento\Backend\Block\Template\Context;
use Magento\Catalog\Api\Data\ProductAttributeInterface;
use Magento\Catalog\Model\ResourceModel\Eav\Attribute;
use Magento\Eav\Api\AttributeRepositoryInterface;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\Framework\Api\SortOrder;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\InputException;
use Magento\Swatches\Helper\Data;
use Wyomind\ElasticsearchCore\Helper\Attribute as HelperAttribute;
use Wyomind\ElasticsearchCore\Model\Indexer\Product;
class ProductAttributes extends AbstractAttributes
{
    public $attributeRepository = null;
    public $searchCriteriaBuilder = null;
    /**
     * @var string
     */
    protected $typeId = "product";
    /**
     * @var array
     */
    protected $ignoredAttributes = ["product_weight", "tax_class_id", "visibility", "price", "status", "category_ids", "image", "custom_layout_update", "elasticsearchcore_ignore", "edd_exclude_children", "special_from_date", "special_to_date", "swatch_image", "small_image", "page_layout", "quantity_and_stock_status"];
    /**
     * @var array
     */
    protected $requiredAttributes = ["sku", "name", "quantity_and_stock_status"];
    public $swatchesHelper;
    public $productIndexer;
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
    /**
     * @return array
     * @throws InputException
     */
    public function getAttributes()
    {
        $indexableAttributes = $this->productIndexer->getIndexableAttributes(null);
        $typeCode = ProductAttributeInterface::ENTITY_TYPE_CODE;
        $searchCriteria = $this->searchCriteriaBuilder->addSortOrder(new SortOrder(['direction' => 'asc', 'field' => 'frontend_input']))->create();
        $attributeList = $this->attributeRepository->getList($typeCode, $searchCriteria)->getItems();
        $tmp = [];
        /** @var Attribute $attribute */
        foreach ($attributeList as $attribute) {
            if (in_array($attribute->getAttributeCode(), $this->ignoredAttributes) || preg_match('/use_config/', $attribute->getAttributeCode()) || preg_match('/_type$/', $attribute->getAttributeCode()) || preg_match('/_price$/', $attribute->getAttributeCode()) || preg_match('/^custom_/', $attribute->getAttributeCode()) || $attribute->getFrontendInput() == null) {
                continue;
            }
            $frontendInput = $attribute->getFrontendInput();
            if ($frontendInput == "gallery") {
                $frontendInput = "media_image";
            }
            $tmpAttribute = ["code" => $attribute->getAttributeCode(), "label" => $attribute->getDefaultFrontendLabel(), "backend_type" => $attribute->getBackendType(), "frontend_input" => $frontendInput];
            if ($this->swatchesHelper->isVisualSwatch($attribute)) {
                $tmpAttribute['frontend_input'] = 'visual_swatch';
            }
            if ($this->swatchesHelper->isTextSwatch($attribute)) {
                $tmpAttribute['frontend_input'] = 'text_swatch';
            }
            if (isset($indexableAttributes[$attribute->getAttributeCode()]) && isset($indexableAttributes[$attribute->getAttributeCode()]['comment'])) {
                $tmpAttribute['comment'] = $indexableAttributes[$attribute->getAttributeCode()]['comment'];
                $this->requiredAttributes[] = $attribute->getAttributeCode();
            }
            $tmpAttribute["frontend_input_label"] = HelperAttribute::typeTranslation[$tmpAttribute['frontend_input']] ?? ucfirst($tmpAttribute['frontend_input']);
            $tmp[] = $tmpAttribute;
        }
        uasort($tmp, function ($a, $b) {
            if ($a['frontend_input'] == $b['frontend_input']) {
                return strcmp((string) $a['label'], (string) $b['label']);
            } else {
                return strcmp((string) $a['frontend_input'], (string) $b['frontend_input']);
            }
        });
        return $tmp;
    }
}