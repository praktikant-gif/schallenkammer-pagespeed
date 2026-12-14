<?php
namespace Econsor\BodyClass\Model;

use Magento\Framework\View\Element\Context;
use Econsor\BodyClass\Helper\Config;
use Magento\Customer\Model\Group;
use Magento\Customer\Model\Session;
use Magento\Framework\App\ResponseInterface;
use Magento\Framework\View\Result\Page;

/**
 * Class BodyClass
 * @package Econsor\BodyClass\Plugin\Result
 */
class BodyClass
{
    /**
     * @var Session
     */
    protected $_customerSession;
    /**
     * @var Config
     */
    protected $_helper;
    /**
     * @var Context
     */
    protected $context;

    /**
     * BodyClass constructor.
     * @param Context $context
     * @param Session $customerSession
     * @param Config $helper
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $helper
    ) {
        $this->_customerSession = $customerSession;
        $this->_helper = $helper;
        $this->context = $context;
    }

    /**
     * @param Page $subject
     * @param ResponseInterface $response
     * @return ResponseInterface[]
     */
    public function beforeRenderResult(Page $subject, ResponseInterface $response){
        $this->categoryBodyClass($subject);
        $this->customerGroupBodyClass($subject);
        $this->productGroupBodyClass($subject);
        return [$response];
    }

    public function customerGroupBodyClass(Page $subject){
        if($this->_helper->getCustomerGroupBodyClassActive()){
            $subject->getConfig()->addBodyClass("customer-group-".$this->_customerSession->getCustomer()->getGroupId());
        }
    }

    public function categoryBodyClass(Page $subject){
        if($this->_helper->getCategoryBodyClassActive() && $this->context->getRequest()->getFullActionName() == 'catalog_category_view'){
            $subject->getConfig()->addBodyClass("category-".$this->context->getRequest()->getParams('category_id')['id']);
        }
    }

    public function productGroupBodyClass(Page $subject){
        if($this->_helper->getProductBodyClassActive() && ($this->context->getRequest()->getFullActionName() == 'catalog_product_view' || $this->context->getRequest()->getFullActionName() == 'checkout_cart_configure')){
            $subject->getConfig()->addBodyClass("product-".$this->context->getRequest()->getParams('product_id')['id']);
        }
    }
}