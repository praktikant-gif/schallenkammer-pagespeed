<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Block\Adminhtml\Category;

use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\CategoryRepository;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\Template;
class Duplicate extends \Magento\Framework\View\Element\Template
{
    /**
     * @var array
     */
    protected $data;
    public function __construct(\Wyomind\ElasticsearchLayeredNavigation\Helper\Delegate $wyomind, Template\Context $context, array $data = [])
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        parent::__construct($context, $data);
        $this->_template = "Wyomind_ElasticsearchLayeredNavigation::category/duplicate.phtml";
    }
    public function getCategoryOptions($category = null, $addEmpty = true)
    {
        $options = [];
        if ($addEmpty) {
            $options[] = ['name' => '', 'label' => __('Please select a category'), 'value' => ''];
        }
        if (!$category) {
            $category = $this->categoryRepository->get(Category::TREE_ROOT_ID);
        }
        if ($category->getLevel() > 0) {
            $category = $category->load($category->getId());
            $topUseConfig = $category->getData('top_layer_use_store_config') !== "0";
            $leftUseConfig = $category->getData('left_layer_use_store_config') !== "0";
            $rightUseConfig = $category->getData('right_layer_use_store_config') !== "0";
            $mobileUseConfig = $category->getData('mobile_layer_use_store_config') !== "0";
            $label = trim(str_repeat('--', $category->getLevel() - 1) . ' ' . $category->getName());
            $tmp = ['name' => str_replace("'", " ", $category->getName()), 'value' => $category->getId(), 'label' => $label, 'params' => $category->getId() == $this->request->getParam("id") || $topUseConfig && $leftUseConfig && $rightUseConfig && $mobileUseConfig ? ['disabled' => 'disabled'] : []];
            if ($category->getId() == $this->request->getParam("id")) {
                $tmp['params']['style'] = 'color:lightgrey;';
            }
            $options[] = $tmp;
        }
        $children = $category->getCollection();
        $children->addAttributeToSelect('name')->addAttributeToSelect('all_children')->addAttributeToSelect('is_anchor')->setOrder('position', \Zend_Db_Select::SQL_ASC)->addFieldToFilter('parent_id', $category->getId());
        foreach ($children as $child) {
            $options = array_merge($options, $this->getCategoryOptions($child, false));
        }
        return $options;
    }
    public function getCategorySelectHtml()
    {
        $options = $this->getCategoryOptions();
        if ($this->request->getParam('id')) {
            $currentCategory = $this->categoryRepository->get($this->request->getParam('id'));
            $html = "<select id='duplicate_layers_field' name='duplicate_layers' category-name='" . $currentCategory->getName() . "' category-id='" . $currentCategory->getId() . "' class='select admin__control-select'>";
        } else {
            $html = "<select id='duplicate_layers_field' name='duplicate_layers' category-name='' category-id='0' class='select admin__control-select'>";
        }
        foreach ($options as $option) {
            $params = [];
            if (isset($option["params"])) {
                foreach ($option["params"] as $key => $value) {
                    $params[] = $key . "='" . $value . "'";
                }
            }
            $html .= "<option category-name='" . $option['name'] . "' value='" . $option["value"] . "' " . implode(" ", $params) . ">" . $option["label"] . "</option>";
        }
        $html .= "</select>";
        return $html;
    }
    public function categoryHasChildren()
    {
        if (!$this->request->getParam('id')) {
            return false;
        }
        $currentCategory = $this->categoryRepository->get($this->request->getParam('id'));
        return $currentCategory->getChildren() != "";
    }
    public function getCurrentCategoryId()
    {
        return $this->request->getParam('id');
    }
    public function getCurrentCategoryName()
    {
        if (!$this->request->getParam('id')) {
            return "";
        }
        $currentCategory = $this->categoryRepository->get($this->request->getParam('id'));
        return $currentCategory->getName();
    }
}