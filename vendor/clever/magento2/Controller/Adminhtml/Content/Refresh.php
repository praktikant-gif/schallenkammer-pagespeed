<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Content;

/**
 * Class Refresh
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Content
 */
class Refresh extends BaseRouting
{
    /**
     * @return bool
     */
    protected function redirectHandler(): bool
    {
        $status = parent::redirectHandler();

        if (!$status) {
            $this->redirectIfNecessary(self::DASHBOARD_STATE_CODE, self::DASHBOARD_ROUTE);
            $status = true;
        }
        return $status;
    }
}
