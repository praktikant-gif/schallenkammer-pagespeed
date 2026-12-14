<?php
	
namespace Econsor\Schallenkammer\Plugin;

use Magento\Catalog\Model\ProductList;


class DataEdit
{
	
	protected $_storeManager;
	protected $vesHelperData;
	protected $categoryFactory;
	protected $categoryCollectionFactory;


	public function __construct(
		\Ves\Megamenu\Helper\Data $vesHelperData,
		\Magento\Catalog\Model\CategoryFactory $categoryFactory,
		\Magento\Store\Model\StoreManagerInterface $storeManager,
		\Magento\Catalog\Model\ResourceModel\Category\CollectionFactory $categoryCollectionFactory
		) {
		$this->vesHelperData = $vesHelperData;
		$this->categoryFactory = $categoryFactory;
		$this->_storeManager = $storeManager;
		$this->categoryCollectionFactory = $categoryCollectionFactory;
	}

	public function getFirstLevelCategories()
	{
		static $cachedIds = null;
        if ($cachedIds !== null) {
            return $cachedIds;
        }

$levelThreeCategoryIds = array();
		$categories = $this->categoryCollectionFactory->create()                              
    	->addAttributeToSelect('entity_id')
    	->addAttributeToFilter('level',['eq'=>3]);
    	
    	foreach ($categories as $category){
  
			$levelThreeCategoryIds[] = $category->getData('entity_id');
    	}
    	$cachedIds = $levelThreeCategoryIds;
        return $cachedIds;
    }
	 public function getCurrentProduct()
    {
        return $this->registry->registry('current_product');
    }

	public function getEcParentCat($subCategoryId)
	{	
		static $parentNames = [];

if (array_key_exists($subCategoryId, $parentNames)) {
    return $parentNames[$subCategoryId];
}

$subCategory = $this->categoryFactory->create()->load($subCategoryId);
		$parentCatId = $subCategory->getData('parent_id');		
		$loadedParCategory = $this->categoryFactory->create()->load($parentCatId);
		$parentNames[$subCategoryId] = $loadedParCategory->getName();
        return $parentNames[$subCategoryId];
	}

	public function aroundDrawAnchor(\Ves\Megamenu\Helper\Data $subject, callable $proceed, $item){

		$hasChildren = false;
		$tChildren = false;
		if($item['content_type'] == 'parentcat'){
			$catChildren = $this->vesHelperData->getTreeCategories($item['parentcat']);
			if($catChildren) $tChildren = true;
		}
		if(($item['show_footer'] && $item['footer_html']!='') || ($item['show_header'] && $item['header_html']!='') ||  ($item['show_left_sidebar'] && $item['left_sidebar_html']!='') || ($item['show_right_sidebar'] && $item['right_sidebar_html']!='') || ($item['show_content'] && ((($item['content_type'] == 'childmenu' || $item['content_type'] == 'dynamic') && (isset($item['children']) && count($item['children'])>0)) || ($item['content_type'] == 'content' && $item['content_html']!=''))) || ($item['content_type'] == 'parentcat' && $tChildren) ) $hasChildren = true;

		$html = $class = $style = $attr = '';

		// Design
		if(isset($item['color']) && $item['color']!=''){
			$style .= 'color: '.$item['color'].';';
		}
		if(isset($item['bg_color']) && $item['bg_color']!=''){
			$style .= 'background-color: '.$item['bg_color'].';';
		}
		if(isset($item['inline_css']) && $item['inline_css']!=''){
			$style .= $item['inline_css'];
		}
		if($style!='') $style = 'style="' . $style . '"';

		$class .= ' nav-anchor';

		if($item['content_type'] == 'dynamic') $class .= ' subdynamic';
		if($item['is_group']) $class .= ' subitems-group';

		// Custom Link, Category Link
		$href = '';
		$onclick = '';
		if($item['link_type'] == 'custom_link'){
			$link = $item['link'];

			if((strpos($link, ":javascript:") !== false) || (strpos($link, ":JAVASCRIPT:") !== false)){
				$href = '#';
				$onclick = str_replace(array(":javascript:", ":JAVASCRIPT:"), "", $link);
				$onclick = str_replace('"', "'", $onclick);
				$onclick = trim($onclick);
			} else {
				$href = $this->vesHelperData->filter($item['link']);
				if($this->vesHelperData->endsWith($href, '/')){
					$href = substr_replace($href, "", -1);
				}
			}
			
		}elseif($item['link_type'] == 'category_link'){
			if ($category = $this->vesHelperData->getCategory($item['category'])) {
				$href = $category['url'];
				if($urls = parse_url($href)){
					$url_host = isset($urls['host'])?$urls['host']:"";
					$base_url = $this->_storeManager->getStore()->getBaseUrl();
					if($url_host && ($base_urls = parse_url($base_url))) {
						$base_urls['host'] = isset($base_urls['host'])?$base_urls['host']:"";
						if($url_host != $base_urls['host']){
							$href = str_replace($url_host, $base_urls['host'], $href);
						}
					}
				}
			}
		}

		if($class!='') $class = 'class="' . $class . '"';

		// Attributes
		if(isset($item['hover_color']) && $item['hover_color']){
			$attr .= ' data-hover-color="'.$item['hover_color'].'"';
		}
		if(isset($item['bg_hover_color']) && $item['bg_hover_color']){
			$attr .= ' data-hover-bgcolor="'.$item['bg_hover_color'].'"';
		}

		if(isset($item['color']) && $item['color']){
			$attr .= ' data-color="'.$item['color'].'"';
		}

		if(isset($item['bg_color']) && $item['bg_color']){
			$attr .= ' data-bgcolor="'.$item['bg_color'].'"';
		}

		$onclick_attr = '';
        if($onclick) {
            $onclick_attr = ' onclick="'.$onclick.'"';
        }

		$target = $item['target']?'target="' . $item['target'] . '"':'';
		if($href=='') $href = '#';
		if($href == '#') $target = '';
		$html .= '<a href="' . $href . '" ' . $target . ' ' . $attr . ' ' . $style . ' ' . $class .$onclick_attr. '>';

		if(isset($item['category']) && in_array($item['category'], $this->getFirstLevelCategories())){
			$html .= '<div class="sub-menu-img">';
		}

			if($item['show_icon']){
				$html .= '<i class="' .$item['icon_classes'] . '"></i>';
			}

			// Icon Left
			if($item['show_icon'] && $item['icon_position']=='left' && $item['icon']!=''){
				$html .= '<img class="menu-icon icon-left" src="'.$item['icon'].'" alt="'.$item['name'].'"/>';
				if(isset($item['hover_icon']) && $item['hover_icon']) {
					$html .= '<img class="menu-icon icon-left icon-hover" src="'.$item['hover_icon'].'" style="display:none" alt="'.$item['name'].'"/>';
				}
			}

		if(isset($item['category']) && in_array($item['category'], $this->getFirstLevelCategories())){
			$html .= '</div>';
		}

			if(isset($item['category']) && in_array($item['category'], $this->getFirstLevelCategories())){
				$html .= '<div class="sub-menu-text ">';
				
				$html .= '<span class="sub-menu-category">'.$this->getEcParentCat($item['category']).'</span>';
			}
			if($item['name']!=''){

				$html .= '<span>' . $item['name'] . '</span>';
			}

			// Icon Right
			

			if($item['show_icon'] && $item['icon_position']=='right' && $item['icon']!=''){
				$html .= '<img class="menu-icon icon-right" src="'.$item['icon'].'" alt="'.$item['name'].'"/>';
				if(isset($item['hover_icon']) && $item['hover_icon']) {
					$html .= '<img class="menu-icon icon-right icon-hover" src="'.$item['hover_icon'].'" style="display:none" alt="'.$item['name'].'"/>';
				}
			}

		
		if(isset($item['category']) && in_array($item['category'], $this->getFirstLevelCategories())){
				$html .='<div class="sub-menu-items">';
					if($hasChildren) $html .= '<span class="caret"></span><span class="opener"></span>';
				$html .= '</div>';
				$html .= '</div>';
		}else{
			if($hasChildren) $html .= '<span class="caret"></span><span class="opener"></span>';
		}

		$html .= '</a>';
		return $html;
	}
}

?>