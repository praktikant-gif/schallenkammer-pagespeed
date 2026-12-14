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
namespace Extendware\DeeplTranslator\Controller\Adminhtml\Page;

use Extendware\DeeplTranslator\Controller\Adminhtml\AbstractAction;

use Extendware\DeeplTranslator\Model\Translator\Page;

use Magento\Backend\App\Action\Context;

class Translation extends AbstractAction
{
    /**
     * @var Page
     */
    protected $_pageTranslator;

    /**
     * @param Context $context
     * @param Page $productTranslator
     */
    public function __construct(
        Context $context,
        Page $pageTranslator
    ) {
        $this->_pageTranslator = $pageTranslator;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface|void
     */
    public function execute()
    {
        $pageId = $this->getRequest()->getParam('page');
        $storeId = $this->getRequest()->getParam('store');

        try {
            $this->_pageTranslator->translatePage($pageId, $storeId);
        } catch (\Exception $e) {
            $this->messageManager->addError(__('Page couldn\'t be translated. %1', $e->getMessage()));
        }
        $this->messageManager->addSuccessMessage(__('Page translated'));
        $this->_redirect('cms/page/');
    }
}
