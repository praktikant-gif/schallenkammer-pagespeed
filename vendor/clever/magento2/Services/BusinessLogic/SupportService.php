<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\SupportConsole\SupportService as BaseSupportService;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\Uninstall\UninstallService;
use Magento\Framework\App\ProductMetadataInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Module\ModuleListInterface;

class SupportService extends BaseSupportService
{
    /**
     * @var Url
     */
    private $url;

    /**
     * @var ProductMetadataInterface $productMetadata
     */
    private $productMetadata;

    /**
     * @var ModuleListInterface $moduleList
     */
    private $moduleList;

    /**
     * @var UninstallService
     */
    private $uninstallService;

    /**
     * SupportService constructor.
     *
     * @param Url $url
     * @param ProductMetadataInterface $metadata
     * @param ModuleListInterface $moduleList
     * @param UninstallService $uninstallService
     */
    public function __construct(
        Url $url,
        ProductMetaDataInterface $metadata,
        ModuleListInterface $moduleList,
        UninstallService $uninstallService
    ) {
        $this->url = $url;
        $this->productMetadata = $metadata;
        $this->moduleList = $moduleList;
        $this->uninstallService = $uninstallService;
    }

    /**
     * Returns system version
     *
     * @return string
     */
    protected function getSystemVersion(): string
    {
        return $this->productMetadata->getVersion();
    }

    /**
     * Returns integration version
     *
     * @return mixed|string
     */
    protected function getIntegrationVersion()
    {
        $moduleInfo = $this->moduleList->getOne('CleverReach_CleverReachIntegration');

        return $moduleInfo['setup_version'];
    }

    /**
     * Returns dynamic content url
     *
     * @return mixed[]
     *
     * @throws NoSuchEntityException
     */
    protected function getDynamicContentUrls(): array
    {
        return [
            'PRODUCT_SEARCH_ENDPOINT' => $this->url->getFrontUrl('cleverreach/search/productsearch')
        ];
    }

    /**
     * Returns webhook url
     *
     * @return mixed
     *
     * @throws NoSuchEntityException
     */
    protected function getWebhookUrl()
    {
        return [
            'RECEIVER_HOOK_ENDPOINT' => $this->url->getFrontUrl('cleverreach/webhook/receivereventwebhook'),
            'FORM_HOOK_ENDPOINT' => $this->url->getFrontUrl('cleverreach/webhook/formeventwebhook'),
            'GROUP_HOOK_ENDPOINT' => $this->url->getFrontUrl('cleverreach/webhook/groupeventwebhook')
        ];
    }

    /**
     * Hard reset
     *
     */
    protected function hardReset(): void
    {
        $this->uninstallService->removeData();
    }
}
