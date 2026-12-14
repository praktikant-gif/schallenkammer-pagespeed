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
namespace Extendware\DeeplTranslator\Controller\Adminhtml\Attribute;

use Extendware\DeeplTranslator\Controller\Adminhtml\AbstractAction;
use Extendware\DeeplTranslator\Model\Translator\Attribute;
use Magento\Backend\App\Action\Context;

class Translation extends AbstractAction
{
    /**
     * @var Attribute
     */
    protected $_attributeTranslator;

    /**
     * @param Context $context
     * @param Category $categoryTranslator
     */
    public function __construct(
        Context $context,
        Attribute $attributeTranslator
    ) {
        $this->_attributeTranslator = $attributeTranslator;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface|void
     */
    public function execute()
    {
        $attribute = $this->getRequest()->getParam('attribute');
        $store = $this->getRequest()->getParam('store');
        $source = $this->getRequest()->getParam('source');

        try {
            $this->_attributeTranslator->translateAttribute($attribute, $store, $source);
        } catch (\Exception $e) {
            $this->messageManager->addErrorMessage(__('Attribute couldn\'t be translated. %1', $e->getMessage()));
        }
        $this->_redirect('catalog/product_attribute/edit', ['attribute_id' => $attribute]);
    }
}
