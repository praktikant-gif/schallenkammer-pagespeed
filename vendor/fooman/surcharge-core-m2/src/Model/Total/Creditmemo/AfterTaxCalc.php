<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Surcharge\Model\Total\Creditmemo;

class AfterTaxCalc extends \Magento\Sales\Model\Order\Creditmemo\Total\AbstractTotal
{

    /**
     * @param  \Magento\Sales\Model\Order\Creditmemo $creditmemo
     *
     * @deprecated from 12.3.1
     * @see \Fooman\Surcharge\Plugin\Creditmemo
     * @return $this
     */
    public function collect(\Magento\Sales\Model\Order\Creditmemo $creditmemo)
    {
        return $this;
    }
}
