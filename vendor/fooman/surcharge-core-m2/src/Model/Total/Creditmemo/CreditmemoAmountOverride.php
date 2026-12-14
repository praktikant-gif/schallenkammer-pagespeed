<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Surcharge\Model\Total\Creditmemo;

use Fooman\Surcharge\Api\Data\CreditmemoAmountOverrideInterface;

class CreditmemoAmountOverride implements CreditmemoAmountOverrideInterface
{

    private $typeId;
    private $taxInclAmount;

    /** @inerhitDoc */
    public function getTypeId()
    {
        return $this->typeId;
    }

    /** @inerhitDoc */
    public function setTypeId($typeId)
    {
        $this->typeId = $typeId;
    }

    /** @inerhitDoc */
    public function getTaxInclAmount()
    {
        return $this->taxInclAmount;
    }

    /** @inerhitDoc */
    public function setTaxInclAmount($amount)
    {
        $this->taxInclAmount = $amount;
    }
}
