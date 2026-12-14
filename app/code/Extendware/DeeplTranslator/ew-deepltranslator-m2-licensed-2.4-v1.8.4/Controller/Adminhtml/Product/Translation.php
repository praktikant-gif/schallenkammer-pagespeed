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
namespace Extendware\DeeplTranslator\Controller\Adminhtml\Product;

use Extendware\DeeplTranslator\Controller\Adminhtml\AbstractAction;

use Extendware\DeeplTranslator\Model\Translator\Product;

use Magento\Backend\App\Action\Context;

class Translation extends AbstractAction
{
    /**
     * @var Product
     */
    protected $_productTranslator;

    /**
     * @param Context $context
     * @param Product $productTranslator
     */
    public function __construct(
        Context $context,
        Product $productTranslator
    ) {
        $this->_productTranslator = $productTranslator;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface|void
     */
    public function execute()
    {
        $productId = $this->getRequest()->getParam('product');
        $storeId = $this->getRequest()->getParam('store');
        $source = $this->getRequest()->getParam('source');

        try {
            $this->_productTranslator->translateProduct($productId, $storeId, $source);
        } catch (\Exception $e) {
            $this->messageManager->addError(__('Product couldn\'t be translated. %1', $e->getMessage()));
        }
        $this->messageManager->addSuccessMessage(__('Product translated'));
        $this->_redirect('catalog/product/edit', ['id' => $productId, 'store' => $storeId]);
    }
}
