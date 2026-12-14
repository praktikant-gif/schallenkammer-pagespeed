<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Content;

/**
 * Class AbandonedCart
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Content
 */
class AbandonedCart extends BaseRouting
{
    /**
     * @return bool
     */
    protected function redirectHandler(): bool
    {
        $status = parent::redirectHandler();

        if (!$status) {
            $this->redirectIfNecessary(self::ABANDONED_CART_STATE_CODE, self::ABANDONED_CART_ROUTE);
            $status = true;
        }
        return $status;
    }
}
