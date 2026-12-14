<?php

namespace CleverReach\CleverReachIntegration\Controller\Adminhtml\Content;

/**
 * Class Forms
 *
 * @package CleverReach\CleverReachIntegration\Controller\Adminhtml\Content
 */
class Forms extends BaseRouting
{
    /**
     * @return bool
     */
    protected function redirectHandler(): bool
    {
        $status = parent::redirectHandler();

        if (!$status) {
            $this->redirectIfNecessary(self::FORMS_STATE_CODE, self::FORMS_ROUTE);
            $status = true;
        }
        return $status;
    }
}
