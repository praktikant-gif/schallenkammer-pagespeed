<?php


namespace Magecomp\Hcaptcha\Plugin\Block\Account;

use Magento\Customer\Block\Account\AuthenticationPopup;
use Magecomp\Hcaptcha\Model\Config;
use Magecomp\Hcaptcha\Model\LayoutSettings;

class AuthenticationPopupPlugin
{
    /**
     * @var LayoutSettings
     */
    private $layoutSettings;

    /**
     * @var Config
     */
    private $config;

    /**
     * @param LayoutSettings $layoutSettings
     * @param Config|null $config
     */
    public function __construct(
        LayoutSettings $layoutSettings,
        Config $config
    ) {
        $this->layoutSettings = $layoutSettings;
        $this->config = $config;
    }

    /**
     * @param AuthenticationPopup $subject
     * @param string $result
     * @return string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetJsLayout(AuthenticationPopup $subject, $result)
    {
        $layout = json_decode($result, true);

        if ($this->config->isEnabledFrontend()) {
            $layout['components']['authenticationPopup']['children']['magecomp_hcaptcha']['settings']
                = $this->layoutSettings->getCaptchaSettings();
        }

        if (isset($layout['components']['authenticationPopup']['children']['magecomp_hcaptcha'])
            && !$this->config->isEnabledFrontend()
        ) {
            unset($layout['components']['authenticationPopup']['children']['magecomp_hcaptcha']);
        }

        return json_encode($layout);
    }
}
