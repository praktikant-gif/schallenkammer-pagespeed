<?php

namespace CleverReach\CleverReachIntegration\Block\Adminhtml\Content;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;

/**
 * Class Autoconfigure
 *
 * @package CleverReach\CleverReachIntegration\Block\Adminhtml\Content
 */
class Autoconfigure extends Template
{
    /**
     * @var UrlInterface
     */
    private $backendUrl;

    /**
     * Autoconfigure constructor.
     *
     * @param Template\Context $context
     * @param UrlInterface $backendUrl
     * @param mixed[] $data
     */
    public function __construct(
        Template\Context $context,
        UrlInterface $backendUrl,
        array $data
    ) {
        $this->backendUrl = $backendUrl;
        parent::__construct($context, $data);
    }

    /**
     * Set up values for AutoConfigure screen
     *
     * @return array<string, mixed>
     */
    public function getAutoConfigureConfig(): array
    {
        $autoconfigureState = $this->getConfigService()->getAutoConfigurationState();

        return [
            'testServerConfigurationUrl' => $this->backendUrl->getUrl('cleverreach/autoconfigure/startserverconfiguration'),
            'checkStatusUrl' => $this->backendUrl->getUrl('cleverreach/autoconfigure/checkstatus'),
            'autoconfigureFailed' => !empty($autoconfigureState) && $autoconfigureState === 'failed',
        ];
    }

    /**
     * @return ConfigService
     */
    private function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }
}
