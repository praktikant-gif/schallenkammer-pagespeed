<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Content;

/**
 * Class Settings
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Content
 */
class Settings extends BaseRouting
{
    /**
     * @return bool
     */
    protected function redirectHandler(): bool
    {
        $status = parent::redirectHandler();

        if (!$status) {
            $this->redirectIfNecessary(self::SETTINGS_STATE_CODE, self::SETTINGS_ROUTE);
            $status = true;
        }
        return $status;
    }
}
