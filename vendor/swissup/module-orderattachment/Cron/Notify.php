<?php

namespace Swissup\Orderattachment\Cron;

use Magento\Backend\Model\UrlInterface;
use Magento\Framework\Stdlib\DateTime;
use Magento\Framework\Translate\Inline\StateInterface as InlineTranslation;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\ScopeInterface;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory as OrderCollectionFactory;
use Swissup\Orderattachment\Helper\Config;
use Swissup\Orderattachment\Model\Attachment;
use Swissup\Orderattachment\Model\ResourceModel\Attachment\CollectionFactory as AttachmentCollectionFactory;

class Notify
{
    private AttachmentCollectionFactory $attachmentCollectionFactory;

    private OrderCollectionFactory $orderCollectionFactory;

    private Config $configHelper;

    private TransportBuilder $transportBuilder;

    private InlineTranslation $inlineTranslation;

    private UrlInterface $urlBuilder;

    public function __construct(
        AttachmentCollectionFactory $attachmentCollectionFactory,
        OrderCollectionFactory $orderCollectionFactory,
        Config $configHelper,
        TransportBuilder $transportBuilder,
        InlineTranslation $inlineTranslation,
        UrlInterface $urlBuilder
    ) {
        $this->attachmentCollectionFactory = $attachmentCollectionFactory;
        $this->orderCollectionFactory = $orderCollectionFactory;
        $this->configHelper = $configHelper;
        $this->transportBuilder = $transportBuilder;
        $this->inlineTranslation = $inlineTranslation;
        $this->urlBuilder = $urlBuilder;
    }

    public function execute()
    {
        $tooOldLimit = (new \DateTime)->modify('-2 days')->format(DateTime::DATETIME_PHP_FORMAT);
        $collection = $this->attachmentCollectionFactory->create()
            ->setWithIncrementId(false)
            ->addFieldToFilter('modified_at', ['gt' => $tooOldLimit])
            ->addFieldToFilter('notify', ['gt' => Attachment::NOTIFY_NONE]);

        if (!count($collection)) {
            return;
        }

        if (!$this->configHelper->isNotificationEnabled()) {
            return $collection->getConnection()->update($collection->getMainTable(), [
                'notify' => Attachment::NOTIFY_NONE,
            ], [
                'notify > ?' => Attachment::NOTIFY_NONE,
            ]);
        }

        $skipOrderIds = [];
        $maxDate = (new \DateTime)->modify('-7 minutes');
        foreach ($collection as $attachment) {
            $date = new \DateTime($attachment->getModifiedAt());

            if ($date > $maxDate) {
                $skipOrderIds[$attachment->getOrderId()] = $attachment->getOrderId();
            }
        }

        $orderIds = array_diff($collection->getColumnValues('order_id'), $skipOrderIds);
        if (!$orderIds) {
            return;
        }

        $orders = $this->orderCollectionFactory->create()->addFieldToFilter('entity_id', $orderIds);
        foreach ($orders as $order) {
            $collection->getConnection()->update($collection->getMainTable(), [
                'notify' => Attachment::NOTIFY_NONE,
            ], [
                'order_id = ?' => $order->getId(),
            ]);

            $attachment = $collection->getItemByColumnValue('order_id', $order->getId());

            $this->sendEmail($order, $attachment->getNotify() == Attachment::NOTIFY_ADMIN);
        }
    }

    protected function sendEmail($order, $isToAdmin)
    {
        $toEmail = $order->getCustomerEmail();
        $toName = $order->getCustomerFirstName();

        if ($isToAdmin) {
            $toEmail = $this->getConfigValue('trans_email/ident_sales/email', $order->getStoreId());
            $toName = $this->getConfigValue('trans_email/ident_sales/name', $order->getStoreId());
        }

        $this->inlineTranslation->suspend();

        $this->transportBuilder
            ->setTemplateIdentifier(
                $this->configHelper->getNotificationTemplateId($order->getStoreId())
            )
            ->setTemplateOptions([
                'area' => \Magento\Framework\App\Area::AREA_FRONTEND,
                'store' => $order->getStoreId(),
            ])
            ->setTemplateVars([
                'order' => $order,
                'order_id' => $order->getId(),
                'backend_url' => $this->urlBuilder->getUrl('sales/order/view', ['order_id' => $order->getId()]),
                'notify_admin' => $isToAdmin,
                'notify_client' => !$isToAdmin,
            ])
            ->setFrom(
                $this->getConfigValue('sales_email/order/identity', $order->getStoreId())
            )
            ->addTo($toEmail, $toName)
            ->getTransport()
            ->sendMessage();

        $this->inlineTranslation->resume();
    }

    private function getConfigValue($path, $storeId)
    {
        return $this->configHelper->getConfigValue(
            $path,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
