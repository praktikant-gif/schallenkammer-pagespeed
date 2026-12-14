<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Totals\Setup\Patch\Schema;

use Fooman\Totals\Model\CreditmemoTotalManagement;
use Fooman\Totals\Model\OrderTotalFactory;
use Fooman\Totals\Model\OrderTotalManagement;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\Patch\PatchVersionInterface;
use Magento\Framework\Setup\Patch\SchemaPatchInterface;
use Fooman\Totals\Model\ResourceModel\OrderTotal as ResourceOrderTotal;

class RestoreOrderTotals implements SchemaPatchInterface, PatchVersionInterface
{
    /**
     * @var SchemaSetupInterface
     */
    private $schemaSetup;

    /**
     * @var OrderTotalFactory
     */
    private $orderTotalFactory;

    /**
     * @var ResourceOrderTotal
     */
    private $orderResourceTotal;

    /**
     * @var OrderTotalManagement
     */
    private $orderTotalManagement;

    /**
     * @var CreditmemoTotalManagement
     */
    private $creditmemoTotalManagement;

    /**
     * @var array
     */
    private $processedOrdersForRefunds = [];

    /**
     * @param SchemaSetupInterface $schemaSetup
     * @param OrderTotalFactory $orderTotalFactory
     * @param ResourceOrderTotal $orderResourceTotal
     * @param OrderTotalManagement $orderTotalManagement
     * @param CreditmemoTotalManagement $creditmemoTotalManagement
     */
    public function __construct(
        SchemaSetupInterface $schemaSetup,
        OrderTotalFactory $orderTotalFactory,
        ResourceOrderTotal $orderResourceTotal,
        OrderTotalManagement $orderTotalManagement,
        CreditmemoTotalManagement $creditmemoTotalManagement
    ) {
        $this->orderTotalFactory = $orderTotalFactory;
        $this->schemaSetup = $schemaSetup;
        $this->orderResourceTotal = $orderResourceTotal;
        $this->orderTotalManagement = $orderTotalManagement;
        $this->creditmemoTotalManagement = $creditmemoTotalManagement;
    }

    /*
     * Fixes previous faulty patch \Fooman\Totals\Setup\Patch\Schema\RemoveOrphanedOrderTotals
     */
    public function apply()
    {
        if ($this->checkRequired()) {
            $withMissing = $this->getAllWithMissingInvoices();
            foreach ($withMissing as $invoiceTotalData) {
                $this->fixSingleInvoice($invoiceTotalData);
            }
        }
        return $this;
    }

    /**
     * {@inheritdoc}
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * {@inheritdoc}
     */
    public static function getVersion()
    {
        return '11.4.2';
    }

    /**
     * {@inheritdoc}
     */
    public function getAliases()
    {
        return [];
    }

    private function checkRequired()
    {
        $select = $this->schemaSetup->getConnection()->select()->from(
            $this->schemaSetup->getTable('patch_list'),
            'COUNT(*)' //@phpstan-ignore-next-line
        )->where('patch_name=?', \Fooman\Totals\Setup\Patch\Schema\RemoveOrphanedOrderTotals::class);
        $oldPatch = $this->schemaSetup->getConnection()->fetchOne($select);
        if ($oldPatch == 0) {
            return false;
        }

        $select = $this->schemaSetup->getConnection()->select()->from(
            ['fti' => $this->schemaSetup->getTable('fooman_totals_invoice')],
            'COUNT(*)'
        )->joinLeft(
            ['fto' => $this->schemaSetup->getTable('fooman_totals_order')],
            'fti.order_id = fto.order_id AND fti.type_id = fto.type_id',
            []
        )->where('fto.order_id is NULL');

        return $this->schemaSetup->getConnection()->fetchAll($select) > 0;
    }

    private function getAllWithMissingInvoices()
    {
        $select = $this->schemaSetup->getConnection()->select()->from(
            ['fti' => $this->schemaSetup->getTable('fooman_totals_invoice')]
        )->joinLeft(
            ['fto' => $this->schemaSetup->getTable('fooman_totals_order')],
            'fti.order_id = fto.order_id AND fti.type_id = fto.type_id',
            []
        )->where('fto.order_id is NULL');

        return $this->schemaSetup->getConnection()->fetchAll($select);
    }

    private function fixSingleInvoice($invoiceData)
    {
        $orderTotal = $this->getCorrespondingOrNewOrderTotal(
            $invoiceData['type_id'],
            $invoiceData['order_id'],
            $invoiceData['creation_time']
        );
        $orderTotal->setAmount($orderTotal->getAmount() + $invoiceData['amount']);
        $orderTotal->setBaseAmount($orderTotal->getBaseAmount() + $invoiceData['base_amount']);
        $orderTotal->setTaxAmount($orderTotal->getTaxAmount() +$invoiceData['tax_amount']);
        $orderTotal->setBaseTaxAmount($orderTotal->getBaseTaxAmount() + $invoiceData['base_tax_amount']);
        $orderTotal->setAmountInvoiced($orderTotal->getAmountInvoiced() + $invoiceData['amount']);
        $orderTotal->setBaseAmountInvoiced($orderTotal->getBaseAmountInvoiced() + $invoiceData['base_amount']);
        $orderTotal->setLabel($invoiceData['label']);
        $orderTotal->setTypeId($invoiceData['type_id']);
        $orderTotal->setCode($invoiceData['code']);
        $orderTotal->setOrderId($invoiceData['order_id']);
        $this->adjustForRefunds($orderTotal);
        $this->orderResourceTotal->save($orderTotal);
    }

    private function adjustForRefunds($orderTotal)
    {
        if (!isset($this->processedOrdersForRefunds[$orderTotal->getOrderId()])) {
            $associatedCreditmemos = $this->creditmemoTotalManagement->getByCodeAndOrderId(
                $orderTotal->getCode(),
                $orderTotal->getOrderId()
            );
            if (count($associatedCreditmemos) > 0) {
                foreach ($associatedCreditmemos as $item) {
                    $orderTotal->setAmountRefunded($orderTotal->getAmountRefunded() + $item->getAmount());
                    $orderTotal->setBaseAmountRefunded($orderTotal->getBaseAmountRefunded() + $item->getBaseAmount());
                }
            }
        }
        $this->processedOrdersForRefunds[$orderTotal->getOrderId()] = true;
    }

    private function getCorrespondingOrNewOrderTotal($typeId, $orderId, $creationTime)
    {
        $orderTotals = $this->orderTotalManagement->getByTypeIdAndOrderId(
            $typeId,
            $orderId
        );

        if (!empty($orderTotals)) {
            return array_shift($orderTotals);
        }
        $orderTotal = $this->orderTotalFactory->create();
        $orderTotal->setCreationTime($creationTime);
        return $orderTotal;
    }
}
