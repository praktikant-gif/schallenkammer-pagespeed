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
use Extendware\DeeplTranslator\Helper\MessageQueue;
use Magento\Backend\App\Action\Context;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;

class Masstranslation extends AbstractAction
{
    /**
     * @var MessageQueue
     */
    protected $_messageQueue;

    /**
     * @var Filter
     */
    protected $_collectionFilter;

    /**
     * @var CollectionFactory
     */
    protected $_collectionFactory;

    /**
     * @param Context $context
     * @param Filter $collectionFilter
     * @param CollectionFactory $collectionFactory
     * @param translatorHelper $translatorHelper
     */
    public function __construct(
        Context $context,
        Filter $collectionFilter,
        CollectionFactory $collectionFactory,
        MessageQueue $messageQueue
    ) {
        $this->_collectionFilter = $collectionFilter;
        $this->_collectionFactory = $collectionFactory;
        $this->_messageQueue = $messageQueue;
        parent::__construct($context);
    }

    /**
     * @throws LocalizedException
     *
     * @return \Magento\Backend\Model\View\Result\Redirect|\Magento\Framework\App\ResponseInterface|\Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $storeId = $this->getRequest()->getParam('store');
        $source = $this->getRequest()->getParam('source');
        $collection = $this->_collectionFilter->getCollection($this->_collectionFactory->create());
        /** @var \Magento\Backend\Model\View\Result\Redirect $resultRedirect */
        $resultRedirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $productIds = [];

        foreach ($collection as $product) {
            $productIds[] = $product->getId();
        }

        if (!empty($productIds)) {
            //with message queue
            $queueAttribute = 'product_action_attribute.translate';
            $processKey = 'product';

            try {
                $this->_messageQueue->publish($storeId, $productIds, $queueAttribute, $processKey, null, $source);
                $this->messageManager->addSuccessMessage(__('Message is added to queue'));
            } catch (LocalizedException $e) {
                $this->messageManager->addErrorMessage(__('%1', $e->getMessage()));
            } catch (\Exception $e) {
                $this->messageManager->addErrorMessage(__('%1', $e->getMessage()));
            }
            //with message queue end
        }

        return $resultRedirect->setPath('catalog/product/');
    }
}
