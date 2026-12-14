<?php

namespace Swissup\Orderattachment\Controller\Attachment;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

abstract class AbstractAction extends \Magento\Framework\App\Action\Action
{
    protected \Swissup\Orderattachment\Helper\Config $configHelper;

    protected \Swissup\Orderattachment\Helper\Attachment $attachmentHelper;

    protected \Magento\Sales\Controller\AbstractController\OrderViewAuthorizationInterface $orderAuthorization;

    protected \Magento\Sales\Model\OrderFactory $orderFactory;

    protected \Magento\Checkout\Model\Session $checkoutSession;

    public function __construct(
        \Magento\Framework\App\Action\Context $context,
        \Swissup\Orderattachment\Helper\Config $configHelper,
        \Swissup\Orderattachment\Helper\Attachment $attachmentHelper,
        \Magento\Sales\Controller\AbstractController\OrderViewAuthorizationInterface $orderAuthorization,
        \Magento\Sales\Model\OrderFactory $orderFactory,
        \Magento\Checkout\Model\Session $checkoutSession
    ) {
        parent::__construct($context);
        $this->configHelper = $configHelper;
        $this->attachmentHelper = $attachmentHelper;
        $this->orderAuthorization = $orderAuthorization;
        $this->orderFactory = $orderFactory;
        $this->checkoutSession = $checkoutSession;
    }

    protected function validate()
    {
        if (!$this->configHelper->isEnabledForCustomerGroup()) {
            throw new LocalizedException('You are not allowed to use attachments');
        }
    }

    protected function loadAttachment()
    {
        return $this->attachmentHelper->loadAttachment(
            $this->getRequest()->getParam('attachment'),
            $this->getRequest()->getParam('hash')
        );
    }

    protected function canEditOrderAttachment($orderId, $attachment): bool
    {
        $order = $this->orderFactory->create()->load($orderId);

        return $order->getId() &&
            $attachment->getOrderId() == $order->getId() &&
            $this->orderAuthorization->canView($order);
    }

    protected function canEditQuoteAttachment($attachment): bool
    {
        return $attachment->getQuoteId() === $this->checkoutSession->getQuote()->getId();
    }
}
