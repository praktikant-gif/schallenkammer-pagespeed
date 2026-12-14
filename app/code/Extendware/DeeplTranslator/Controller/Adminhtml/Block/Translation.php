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
namespace Extendware\DeeplTranslator\Controller\Adminhtml\Block;

use Extendware\DeeplTranslator\Controller\Adminhtml\AbstractAction;

use Extendware\DeeplTranslator\Model\Translator\Block;

use Magento\Backend\App\Action\Context;

class Translation extends AbstractAction
{
    /**
     * @var Block
     */
    protected $_blockTranslator;

    /**
     * @param Context $context
     * @param Block $productTranslator
     */
    public function __construct(
        Context $context,
        Block $blockTranslator
    ) {
        $this->_blockTranslator = $blockTranslator;
        parent::__construct($context);
    }

    /**
     * @return \Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface|void
     */
    public function execute()
    {
        $blockId = $this->getRequest()->getParam('block');
        $storeId = $this->getRequest()->getParam('store');

        try {
            $this->_blockTranslator->translateBlock($blockId, $storeId);
        } catch (\Exception $e) {
            $this->messageManager->addError(__('Block couldn\'t be translated. %1', $e->getMessage()));
        }
        $this->messageManager->addSuccessMessage(__('Block translated'));
        $this->_redirect('cms/block/');
    }
}
