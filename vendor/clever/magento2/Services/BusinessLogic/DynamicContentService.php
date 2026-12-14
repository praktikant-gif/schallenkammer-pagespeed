<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\DynamicContent;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DTO\Response\SearchResult\Settings;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\DynamicContent\DynamicContentService as BaseDynamicContentService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Class DynamicContentService
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic
 */
class DynamicContentService extends BaseDynamicContentService
{
    /**
     * @var Configuration
     */
    private $configService;

    /**
     * @var Url
     */
    private $urlHelper;

    /**
     * DynamicContentService constructor.
     *
     * @param Configuration $configService
     * @param Url $urlHelper
     */
    public function __construct(Configuration $configService, Url $urlHelper)
    {
        $this->configService = $configService;
        $this->urlHelper = $urlHelper;
    }

    /**
     * Return list of supported contents
     *
     * @return DynamicContent[]
     * @throws QueryFilterInvalidParamException
     * @throws NoSuchEntityException
     */
    public function getSupportedDynamicContent(): array
    {
        return [
            $this->createDynamicContent('Product Search'),
        ];
    }

    /**
     * @param string $label
     *
     * @return DynamicContent
     * @throws NoSuchEntityException
     * @throws QueryFilterInvalidParamException
     */
    protected function createDynamicContent(string $label): DynamicContent
    {
        $integrationName = $this->configService->getIntegrationName();
        $url = $this->getUrl();

        $dynamicContent = new DynamicContent();
        $dynamicContent->setUrl($url);
        $dynamicContent->setCors(true);
        $dynamicContent->setIcon(strtolower($integrationName));
        $dynamicContent->setPassword($this->getDynamicContentPassword());
        $dynamicContent->setType(Settings::PRODUCT);
        $dynamicContent->setName(DynamicContent::formatName(
            $integrationName,
            $label
        ));

        return $dynamicContent;
    }

    /**
     * @return string
     *
     * @throws NoSuchEntityException
     */
    private function getUrl(): string
    {
        return $this->urlHelper->getFrontUrl('cleverreach/search/productsearch');
    }
}
