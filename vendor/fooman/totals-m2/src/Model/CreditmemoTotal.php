<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Totals\Model;

use Fooman\Totals\Model\ResourceModel\CreditmemoTotal as ResourceCreditmemoTotal;

class CreditmemoTotal extends OrderTotal implements \Fooman\Totals\Api\Data\CreditmemoTotalInterface
{

    public const KEY_CREDITMEMO_ID = 'creditmemo_id';

    //phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore -- Magento Core Use
    protected function _construct()
    {
        $this->_init(ResourceCreditmemoTotal::class);
    }

    /**
     * Get credit memo id
     *
     * @return int|null
     */
    public function getCreditmemoId()
    {
        return $this->getData(self::KEY_CREDITMEMO_ID);
    }

    /**
     * Set credit memo id
     *
     * @param int $creditmemoId
     *
     * @return void
     */
    public function setCreditmemoId($creditmemoId)
    {
        $this->setData(self::KEY_CREDITMEMO_ID, $creditmemoId);
    }
}
