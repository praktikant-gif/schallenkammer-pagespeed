<?php
namespace Econsor\Schallenkammer\Controller\Customer;

use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\Controller\Result\RedirectFactory;
use Econsor\Schallenkammer\ViewModel\CustomerData;
use Magento\Framework\Controller\Result\Redirect;
use Magento\Framework\App\Action\HttpPostActionInterface;

class SetAcceptance extends Action implements HttpPostActionInterface
{
    /**
     * @var RedirectFactory
     */
    protected $resultRedirectFactory;

    /**
     * @var CustomerData
     */
    protected $customerData;

    /**
     * SetAcceptance constructor.
     *
     * @param Context $context
     * @param RedirectFactory $resultRedirectFactory
     * @param CustomerData $customerData
     */
    public function __construct(
        Context $context,
        RedirectFactory $resultRedirectFactory,
        CustomerData $customerData
    ) {
        parent::__construct($context);
        $this->resultRedirectFactory = $resultRedirectFactory;
        $this->customerData = $customerData;
    }

    /**
     * Execute action based on request and return result
     *
     * @return Redirect
     */
    public function execute(): Redirect
    {
        $accepted = (bool)$this->getRequest()->getParam('accept_conditions', false);

        if ($accepted) {
            $this->customerData->setAcceptedConditions(true);
        }

        /** @var Redirect $resultRedirect */
        $resultRedirect = $this->resultRedirectFactory->create();
        $resultRedirect->setRefererUrl();
        return $resultRedirect;
    }
}