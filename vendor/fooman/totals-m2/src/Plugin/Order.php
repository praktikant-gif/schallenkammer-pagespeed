<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Totals\Plugin;

use Fooman\Totals\Model\GroupFactory;
use Fooman\Totals\Model\OrderTotalManagement;
use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;

class Order
{

    /**
     * @var OrderTotalManagement
     */
    private $orderTotalManagement;

    /**
     * @var OrderExtensionFactory
     */
    private $orderExtensionFactory;

    /**
     * @var GroupFactory
     */
    private $orderTotalGroupFactory;

    /**
     * @param OrderTotalManagement $orderTotalManagement
     * @param OrderExtensionFactory $orderExtensionFactory
     * @param GroupFactory $orderTotalGroupFactory
     */
    public function __construct(
        OrderTotalManagement $orderTotalManagement,
        OrderExtensionFactory $orderExtensionFactory,
        GroupFactory $orderTotalGroupFactory
    ) {
        $this->orderTotalManagement = $orderTotalManagement;
        $this->orderExtensionFactory = $orderExtensionFactory;
        $this->orderTotalGroupFactory = $orderTotalGroupFactory;
    }

    /**
     * @param \Magento\Sales\Model\Order $subject
     * @param \Magento\Sales\Model\Order $result
     * @return \Magento\Sales\Model\Order
     */
    public function afterLoadByIncrementId(
        \Magento\Sales\Model\Order $subject,
        \Magento\Sales\Model\Order $result
    ) {
        $this->applyExtensionAttributes($result);
        return $result;
    }

    /**
     * @param OrderInterface $order
     *
     * @return void
     */
    private function applyExtensionAttributes(OrderInterface $order)
    {
        $extensionAttributes = $order->getExtensionAttributes();
        if (!$extensionAttributes) {
            $extensionAttributes = $this->orderExtensionFactory->create();
        }

        $foomanTotalGroup = $extensionAttributes->getFoomanTotalGroup();
        if (!$foomanTotalGroup) {
            $foomanTotalGroup = $this->orderTotalGroupFactory->create();
        }

        //totals have already been added via collection load
        if (count($foomanTotalGroup->getItems())) {
            return;
        }

        $orderTotals = $this->orderTotalManagement->getByOrderId(
            $order->getEntityId()
        );

        if (!empty($orderTotals)) {
            foreach ($orderTotals as $orderTotal) {
                $foomanTotalGroup->addItem($orderTotal);
            }
        }
        $extensionAttributes->setFoomanTotalGroup($foomanTotalGroup);

        $order->setExtensionAttributes($extensionAttributes);
    }
}
