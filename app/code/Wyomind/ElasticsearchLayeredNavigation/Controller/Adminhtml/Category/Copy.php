<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Controller\Adminhtml\Category;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Catalog\Model\CategoryRepository;

class Copy extends Action
{

    protected $request;
    protected $resultRedirectFactory;
    /**
     * @var CategoryRepository
     */
    protected $categoryRepository;

    /**
     * Duplicate constructor.
     * @param Context $context
     * @param CategoryRepository $categoryRepository
     */
    public function __construct(
        Context $context,
        CategoryRepository $categoryRepository
    ) {
    
        parent::__construct($context);
        $this->request = $context->getRequest();
        $this->resultRedirectFactory = $context->getResultRedirectFactory();
        $this->categoryRepository = $categoryRepository;
    }

    private function getChildIds(&$childIds)
    {
        foreach ($childIds as $childId) {
            if ($childId != "") {
                $categoryFrom = $this->categoryRepository->get($childId);
                $ids = $categoryFrom->getChildren();
                $ids = explode(',', $ids);
                if ($ids != "") {
                    $this->getChildIds($ids);
                }
                $childIds = array_merge($childIds, $ids);
            }
        }
    }

    public function execute()
    {
        $from = $this->request->getParam('from');

        $categoryToDuplicate = $this->categoryRepository->get($from);
        $childIds = $categoryToDuplicate->getChildren();
        $childIds = explode(',', $childIds);
        $this->getChildIds($childIds);
        $childIds = array_filter($childIds);

        $types = ['top', 'left', 'right', 'mobile'];
        $attrs = ['_layer_use_store_config', '_layer_enable', '_layer'];
        foreach ($childIds as $childId) {
            $categoryDestination = $this->categoryRepository->get($childId);
            foreach ($types as $type) {
                foreach ($attrs as $attr) {
                    $attributeCode = $type . $attr;
                    $categoryDestination->setData($attributeCode, $categoryToDuplicate->getData($attributeCode));
                }
            }
            $categoryDestination->save();
        }

        $result = $this->resultRedirectFactory->create()->setPath('catalog/category/index', ['id' => $this->request->getParam('from')]);
        return $result;
    }
}
