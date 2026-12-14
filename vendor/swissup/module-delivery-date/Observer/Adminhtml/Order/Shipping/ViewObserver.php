<?php
namespace Swissup\DeliveryDate\Observer\Adminhtml\Order\Shipping;

use Magento\Framework\Event\Observer as EventObserver;
use Magento\Framework\Event\ObserverInterface;

class ViewObserver implements ObserverInterface
{
    /**
     * @var \Magento\Framework\ObjectManagerInterface
     */
    protected $objectManager;

    /**
     * @var \Magento\Framework\Locale\ResolverInterface
     */
    protected $localeResolver;

    /**
     * @var \Swissup\DeliveryDate\Helper\Data
     */
    protected $configHelper;

    /**
     *
     * @param \Magento\Framework\Locale\ResolverInterface $localeResolver
     */
    public function __construct(
        \Magento\Framework\Locale\ResolverInterface $localeResolver,
        \Swissup\DeliveryDate\Helper\Data $configHelper
    ) {
        $this->localeResolver = $localeResolver;
        $this->configHelper = $configHelper;
    }

    public function execute(EventObserver $observer)
    {
        if ($observer->getElementName() != 'order_shipping_view') {
            return;
        }

        if (!$this->configHelper->isEnabled()) {
            return;
        }

        $orderShippingViewBlock = $observer->getLayout()->getBlock($observer->getElementName());
        $order = $orderShippingViewBlock->getOrder();
        $formattedDate = 'N/A';
        $formattedEditDate = '';
        $deliveryTime = '';

        $deliveryDate = $order->getExtensionAttributes()->getSwissupDeliveryDate();

        if ($deliveryDate) {
            $deliveryTime = $deliveryDate->getTimerange();

            if ($deliveryDate->getDate()) {
                $formatter = new \IntlDateFormatter(
                    $this->localeResolver->getLocale(),
                    \IntlDateFormatter::MEDIUM,
                    \IntlDateFormatter::NONE
                );
                $formattedDate = $formatter->format(
                    new \DateTime($deliveryDate->getDate())
                );
                $formattedEditDate = (new \DateTime($deliveryDate->getDate()))
                    ->format($this->configHelper->getDateFormat());
            }
        }

        $deliveryDateBlock = $observer->getLayout()->createBlock(
            'Magento\Framework\View\Element\Template'
        );
        $deliveryDateBlock->setDeliveryDate($formattedDate);
        $deliveryDateBlock->setDeliveryTime($deliveryTime);
        $deliveryDateBlock->setTemplate('Swissup_DeliveryDate::order/shipping/view.phtml');

        $deliveryDateEditBlock = $observer->getLayout()->createBlock(
            'Swissup\DeliveryDate\Block\Adminhtml\DateField'
        );
        $deliveryDateEditBlock->setDeliveryDate($formattedEditDate);
        $deliveryDateEditBlock->setDeliveryTime($deliveryTime);
        $deliveryDateEditBlock->setTemplate('Swissup_DeliveryDate::date_field.phtml');
        $deliveryDateBlock->setAjaxSaveSubmitUrl($deliveryDateEditBlock->getAjaxSaveSubmitUrl());

        $deliveryDateBlock->setChild('edit_block', $deliveryDateEditBlock);

        $button = $deliveryDateBlock->getLayout()->createBlock(
            \Magento\Backend\Block\Widget\Button::class
        )->setData(
            [
                'label' => __('Save Delivery Date'),
                'class' => 'action-save action-secondary',
            ]
        );
        $deliveryDateBlock->setChild('submit_button', $button);

        $html = $observer->getTransport()->getOutput() . $deliveryDateBlock->toHtml();

        $observer->getTransport()->setOutput($html);
    }
}
