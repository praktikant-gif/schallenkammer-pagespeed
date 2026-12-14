<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace Fooman\Surcharge\Api\Data;

interface CreditmemoAmountOverrideInterface
{

    /**
     * Get typeId
     *
     * @return string|null
     */
    public function getTypeId();

    /**
     * Set typeId
     *
     * @param string $typeId
     * @return void
     */
    public function setTypeId($typeId);

    /**
     * Get amount
     *
     * @return float
     */
    public function getTaxInclAmount();

    /**
     * Set amount
     *
     * @param float $amount
     * @return void
     */
    public function setTaxInclAmount($amount);
}
