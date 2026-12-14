<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Content;

/**
 * Class Autoconfigure
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Content
 */
class Autoconfigure extends BaseRouting
{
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
