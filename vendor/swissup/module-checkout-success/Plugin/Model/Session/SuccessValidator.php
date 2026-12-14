<?php

namespace Swissup\CheckoutSuccess\Plugin\Model\Session;

use Swissup\CheckoutSuccess\Helper\Data as Helper;

class SuccessValidator
{
    /**
     * @var \Magento\Checkout\Model\Session
     */
    private $session;

    /**
     * @var \Magento\Sales\Model\OrderFactory
     */
    private $orderFactory;

    /**
     * @var Helper
     */
    private $helper;

    /**
     * @param \Magento\Checkout\Model\Session   $checkoutSession [description]
     * @param \Magento\Sales\Model\OrderFactory $orderFactory    [description]
     * @param Helper                            $helper          [description]
     */
    public function __construct(
        \Magento\Checkout\Model\Session $checkoutSession,
        \Magento\Sales\Model\OrderFactory $orderFactory,
        Helper $helper
    ) {
        $this->session = $checkoutSession;
        $this->orderFactory = $orderFactory;
        $this->helper = $helper;
    }

    /**
     * After isValid
     * @param  \Magento\Checkout\Model\Session\SuccessValidator $subject
     * @param  bool $result
     * @return bool
     */
    public function afterIsValid(
        \Magento\Checkout\Model\Session\SuccessValidator $subject,
        $result
    ) {
        if (!$result) {
            // $result is FALSE - Magento will redirect to cart
            $request = $this->helper->getRequest();
            $id = $request->getParam('previewObjectId');
            if (!empty($id)) {
                $order = $this->getOrderToPreview($id);
                if ($order->getId()) {
                    $result = true;
                    $this->session->setLastOrderId($order->getId())
                        ->setLastRealOrderId($order->getIncrementId())
                        ->setLastOrderStatus($order->getStatus());
                }
            }
        }

        if (!$this->session->getLastOrderId()) {
            $result = false;
        }

        return $result;
    }

    /**
     * Get order by its external ID
     *
     * @param  srting $incrementId
     * @return \Magento\Sales\Model\Order
     */
    public function getOrderToPreview($incrementId)
    {
        $order = $this->orderFactory->create();
        if ($this->helper->canLoadOrder()) {
            $order->loadByIncrementId($incrementId);
        }

        return $order;
    }
}
