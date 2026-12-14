<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Totals\Observer;

use Fooman\Totals\Api\Data\OrderTotalInterface;
use Fooman\Totals\Model\InvoiceTotalFactory;
use Fooman\Totals\Model\InvoiceTotalManagement;
use Fooman\Totals\Model\OrderTotalManagement;
use Magento\Framework\DB\TransactionFactory;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Event\Observer as EventObserver;
use Magento\Sales\Api\Data\InvoiceInterface;

class InvoiceTotal implements ObserverInterface
{
    /**
     * @var InvoiceTotalFactory
     */
    private $invoiceTotalFactory;

    /**
     * @var InvoiceTotalManagement
     */
    private $invoiceTotalManagement;

    /**
     * @var OrderTotalManagement
     */
    private $orderTotalManagement;

    /**
     * @var TransactionFactory
     */
    private $transactionFactory;

    /**
     * @param InvoiceTotalFactory    $invoiceTotalFactory
     * @param InvoiceTotalManagement $invoiceTotalManagement
     * @param OrderTotalManagement   $orderTotalManagement
     * @param TransactionFactory    $transactionFactory
     */
    public function __construct(
        InvoiceTotalFactory $invoiceTotalFactory,
        InvoiceTotalManagement $invoiceTotalManagement,
        OrderTotalManagement $orderTotalManagement,
        TransactionFactory $transactionFactory
    ) {
        $this->invoiceTotalFactory = $invoiceTotalFactory;
        $this->invoiceTotalManagement = $invoiceTotalManagement;
        $this->orderTotalManagement = $orderTotalManagement;
        $this->transactionFactory = $transactionFactory;
    }

    /**
     * @param EventObserver $observer
     *
     * @return void
     * @throws \Exception
     */
    public function execute(EventObserver $observer)
    {
        $this->saveInvoiceTotals($observer->getInvoice());
    }

    /**
     * @param  InvoiceInterface $invoice
     *
     * @throws \Exception
     */
    private function saveInvoiceTotals(InvoiceInterface $invoice)
    {
        $extensionAttributes = $invoice->getExtensionAttributes();
        if (!$extensionAttributes) {
            return;
        }
        $foomanInvoiceTotalGroup = $extensionAttributes->getFoomanTotalGroup();
        if (!$foomanInvoiceTotalGroup) {
            return;
        }

        $foomanInvoiceTotals = $foomanInvoiceTotalGroup->getItems();
        if (!empty($foomanInvoiceTotals)) {
            $transaction = $this->transactionFactory->create();
            foreach ($foomanInvoiceTotals as $foomanInvoiceTotalItem) {
                $invoiceTotals = false;
                if ($invoice->getEntityId()) {
                    $invoiceTotals = $this->invoiceTotalManagement->getByTypeAndInvoiceId(
                        $foomanInvoiceTotalItem->getTypeId(),
                        $invoice->getEntityId()
                    );
                }

                if (!empty($invoiceTotals)) {
                    $invoiceTotal = array_shift($invoiceTotals);
                } else {
                    $invoiceTotal = $this->invoiceTotalFactory->create();
                }

                $invoiceTotal->setAmount($foomanInvoiceTotalItem->getAmount());
                $invoiceTotal->setBaseAmount($foomanInvoiceTotalItem->getBaseAmount());
                $invoiceTotal->setTaxAmount($foomanInvoiceTotalItem->getTaxAmount());
                $invoiceTotal->setBaseTaxAmount($foomanInvoiceTotalItem->getBaseTaxAmount());
                $invoiceTotal->setTaxPercent($foomanInvoiceTotalItem->getTaxPercent());
                $invoiceTotal->setLabel($foomanInvoiceTotalItem->getLabel());
                $invoiceTotal->setTypeId($foomanInvoiceTotalItem->getTypeId());
                $invoiceTotal->setCode($foomanInvoiceTotalItem->getCode());
                $invoiceTotal->setOrderId($invoice->getOrderId());
                $invoiceTotal->setInvoiceId($invoice->getEntityId());
                $transaction->addObject($invoiceTotal);

                //Update corresponding order total
                $orderTotal = $this->getCorrespondingOrderTotal($foomanInvoiceTotalItem, $invoice);

                if ($orderTotal) {
                    if (!$orderTotal->getOrderId()) {
                        $orderTotal->setOrderId($invoice->getOrderId());
                    }
                    $orderTotal->setAmountInvoiced(
                        $orderTotal->getAmountInvoiced() + $foomanInvoiceTotalItem->getAmount()
                    );
                    $orderTotal->setBaseAmountInvoiced(
                        $orderTotal->getBaseAmountInvoiced() + $foomanInvoiceTotalItem->getBaseAmount()
                    );

                    $transaction->addObject($orderTotal);
                }
            }
            $transaction->save();
        }
    }

    /**
     * @param $invoiceTotal
     * @param $invoice
     *
     * @return OrderTotalInterface|mixed
     */
    public function getCorrespondingOrderTotal($invoiceTotal, $invoice)
    {
        if ($invoice->getOrderId()) {
            $orderTotals = $this->orderTotalManagement->getByTypeIdAndOrderId(
                $invoiceTotal->getTypeId(),
                $invoice->getOrderId()
            );

            if (!empty($orderTotals)) {
                return array_shift($orderTotals);
            }
        }

        $order = $invoice->getOrder();
        $extensionAttributes = $order->getExtensionAttributes();
        $orderTotalGroup = $extensionAttributes->getFoomanTotalGroup();

        return $orderTotalGroup->getByTypeId($invoiceTotal->getTypeId());
    }
}
