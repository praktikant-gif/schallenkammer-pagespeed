<?php

namespace Swissup\CheckoutSuccess\Plugin\Response\HeaderProvider;

use Magento\Framework\App\Response\HeaderProvider\XFrameOptions as Subject;
use Swissup\CheckoutSuccess\Helper\Data as Helper;

class XFrameOptions
{
    /**
     * @var \Swissup\CheckoutSuccess\Helper\Data
     */
    private $helper;

    /**
     * @param Helper $helper
     */
    public function __construct(
        Helper $helper
    ) {
        $this->helper = $helper;
    }

    /**
     * Disable x-frame-options header when order preview
     * for checkout success is running
     *
     * @param  Subject $subject
     * @param  bool    $result
     * @return bool
     */
    public function afterCanApply(
        Subject $subject,
        $result
    ) {
        if ($this->helper->isOnSuccessPage()
            && $this->helper->canLoadOrder()
        ) {
            return false;
        }

        return $result;
    }
}
