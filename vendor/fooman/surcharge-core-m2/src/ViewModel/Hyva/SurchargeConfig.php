<?php
/**
 * @copyright Copyright (c) 2016 Fooman Limited (http://www.fooman.co.nz)
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Fooman\Surcharge\ViewModel\Hyva;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Fooman\Surcharge\Model\SurchargeConfigProvider;

class SurchargeConfig implements ArgumentInterface
{

    private $surchargeConfig;

    public function __construct(
        SurchargeConfigProvider $surchargeConfig
    ) {
        $this->surchargeConfig = $surchargeConfig;
    }

    public function isZeroDisplayed()
    {
        return $this->surchargeConfig->isZeroDisplayed();
    }

    public function getConfig()
    {
        return $this->surchargeConfig->getConfig()['foomanSurchargeConfig'];
    }
}
