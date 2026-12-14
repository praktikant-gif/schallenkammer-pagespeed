<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Controller\Adminhtml\Category;

use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Catalog\Model\CategoryRepository;

class Duplicate extends Action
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

    public function execute()
    {
        $from = $this->request->getParam('from');
        $toDuplicate = $this->request->getParam('to_duplicate');

        $categoryFrom = $this->categoryRepository->get($from);
        $categoryToDuplicate = $this->categoryRepository->get($toDuplicate);

        $types = ['top', 'left', 'right', 'mobile'];
        $attrs = ['_layer_use_store_config', '_layer_enable', '_layer'];
        foreach ($types as $type) {
            foreach ($attrs as $attr) {
                $attributeCode = $type . $attr;
                $categoryFrom->setData($attributeCode, $categoryToDuplicate->getData($attributeCode));
            }
        }
        $categoryFrom->save();

        $result = $this->resultRedirectFactory->create()->setPath('catalog/category/index', ['id' => $this->request->getParam('from')]);
        return $result;
    }
}
