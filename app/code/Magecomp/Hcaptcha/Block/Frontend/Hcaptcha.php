<?php
namespace Magecomp\Hcaptcha\Block\Frontend;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\Element\Template;
use Magecomp\Hcaptcha\Model\Config;
use Magecomp\Hcaptcha\Model\LayoutSettings;
use Magento\Framework\App\Config\ScopeConfigInterface;

class Hcaptcha extends Template
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var LayoutSettings
     */
    private $layoutSettings;

    /**
     * @param Template\Context $context
     * @param null $decoder @deprecated
     * @param null $encoder @deprecated
     * @param LayoutSettings $layoutSettings
     * @param array $data
     * @param Config|null $config
     */
    protected $data;
    public function __construct(
        Template\Context $context,
        ScopeConfigInterface $scopeConfig,
        $decoder,
        $encoder,
        LayoutSettings $layoutSettings,
        array $data = [],
        Config $config = null
    ) {
        parent::__construct($context, $data);
        $this->layoutSettings = $layoutSettings;
        $this->_scopeConfig = $scopeConfig;
        $this->config = $config ?: ObjectManager::getInstance()->get(Config::class);
    }

    /**
     *
     * @return string
     */
    public function getPublicKey()
    {
        return $this->config->getPublicKey();
    }
    public function FrontendDisplay()
    {
        $Displayon = $this->_scopeConfig->getValue('magecomp_hcaptcha/frontend/hcaptcha_display');
        return $Displayon;
    }

    /**
     *
     */
    public function getHcaptchaId()
    {
        return (string) $this->getData('HcaptchaId') ? : 'magecomp-hcaptcha-' . $this->getNameInLayout();
    }

    /**
     * @inheritdoc
     */
    public function getJsLayout()
    {
        $layout = json_decode(parent::getJsLayout(), true);

        if ($this->config->isEnabledFrontend()) {
            // Backward compatibility with fixed scope name
            if (isset($layout['components']['magecomp-hcaptcha'])) {
                $layout['components'][$this->getHcaptchaId()] = $layout['components']['magecomp-hcaptcha'];
                unset($layout['components']['magecomp-hcaptcha']);
            }

            $hcaptchaComponentSettings = [];
            if (isset($layout['components'][$this->getHcaptchaId()]['settings'])) {
                $hcaptchaComponentSettings = $layout['components'][$this->getHcaptchaId()]['settings'];
            }
            $layout['components'][$this->getHcaptchaId()]['settings'] = array_replace_recursive(
                $this->layoutSettings->getCaptchaSettings(),
                $hcaptchaComponentSettings
            );
            $layout['components'][$this->getHcaptchaId()]['hcaptchaId'] = $this->getHcaptchaId();
        }

        return json_encode($layout);
    }

    /**
     * @return string
     */
    public function toHtml()
    {
        if (!$this->config->isEnabledFrontend()) {
            return '';
        }
        return parent::toHtml();
    }
}
