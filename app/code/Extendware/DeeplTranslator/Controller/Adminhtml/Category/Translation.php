<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Controller\Adminhtml\Category;

use Extendware\DeeplTranslator\Controller\Adminhtml\AbstractAction;
use Extendware\DeeplTranslator\Model\Translator\Category;
use Magento\Backend\App\Action\Context;

class Translation extends AbstractAction
{
    /**
     * @var Category
     */
    protected $_categoryTranslator;

    /**
     * @param Context $context
     * @param Category $categoryTranslator
     */
    public function __construct(
        Context $context,
        Category $categoryTranslator
    ) {
        $this->_categoryTranslator = $categoryTranslator;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface|void
     */
    public function execute()
    {
        $categoryId = $this->getRequest()->getParam('category');
        $storeId = $this->getRequest()->getParam('store');
        $source = $this->getRequest()->getParam('source');

        try {
            $this->_categoryTranslator->translateCategory($categoryId, $storeId, $source);
        } catch (\Exception $e) {
            $this->messageManager->addError(__('Category couldn\'t be translated. %1', $e->getMessage()));
        }
        $this->messageManager->addSuccessMessage(__('Category translated'));
        $this->_redirect('catalog/category/edit', ['id' => $categoryId, 'store' => $storeId]);
    }
}
