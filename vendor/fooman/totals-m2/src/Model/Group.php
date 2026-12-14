<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Totals\Model;

class Group implements \Fooman\Totals\Api\Data\TotalGroupInterface
{

    public function __construct(
        \Fooman\Totals\Model\OrderTotalFactory $orderTotalFactory,
        array $data = []
    ) {
        if (isset($data['items'])) {
            $i = 0;
            foreach ($data['items'] as $itemData) {
                $item = $orderTotalFactory->create(['data' => $itemData]);
                $this->addItem($item, $i++);
            }
        }
    }

    /**
     * @var array
     */
    private $items = [];

    /**
     * @var array
     */
    private $sortOrder = [];

    public function getItems()
    {
        uasort($this->sortOrder, static function ($a, $b) {
            return $a - $b;
        });
        $sortedItems = [];
        foreach ($this->sortOrder as $typeId => $sortOrder) {
            if (isset($this->items[$typeId])) {
                $sortedItems[$typeId] = $this->items[$typeId];
            }
        }
        return $sortedItems;
    }

    /**
     * @param array $items
     */
    public function setItems(array $items)
    {
        $this->sortOrder = [];
        $i = 0;
        foreach ($items as $item) {
            $this->sortOrder[$item->getTypeId()] = $i++;
        }
        $this->items = $items;
    }

    /**
     * @param \Fooman\Totals\Api\Data\TotalInterface $item
     * @param int $sortOrder
     * @return void
     */
    public function addItem(\Fooman\Totals\Api\Data\TotalInterface $item, $sortOrder = 0)
    {
        $this->sortOrder[$item->getTypeId()] = $sortOrder;
        $this->items[$item->getTypeId()] = $item;
    }

    /**
     * @param string $typeId
     *
     * @return bool|\Fooman\Totals\Api\Data\TotalInterface
     */
    public function getByTypeId($typeId)
    {
        if (isset($this->items[$typeId])) {
            return $this->items[$typeId];
        }
        return false;
    }

    /**
     * @param string $typeId
     *
     * @return void
     */
    public function removeByTypeId($typeId)
    {
        unset($this->sortOrder[$typeId], $this->items[$typeId]);
    }
}
