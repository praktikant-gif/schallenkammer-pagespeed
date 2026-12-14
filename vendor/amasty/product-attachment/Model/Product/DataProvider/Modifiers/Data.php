<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Product\DataProvider\Modifiers;

use Amasty\ProductAttachment\Api\Data\FileScopeInterface;
use Amasty\ProductAttachment\Controller\Adminhtml\RegistryConstants;
use Amasty\ProductAttachment\Model\ConfigProvider;
use Amasty\ProductAttachment\Model\File\FileScope\FileScopeDataProviderInterface;
use Magento\Catalog\Model\Locator\LocatorInterface;

class Data
{
    /**
     * @var LocatorInterface
     */
    private $locator;

    /**
     * @var FileScopeDataProviderInterface
     */
    private $fileScopeDataProvider;

    /**
     * @var ConfigProvider
     */
    private $configProvider;

    public function __construct(
        LocatorInterface $locator,
        FileScopeDataProviderInterface $fileScopeDataProvider,
        ConfigProvider $configProvider
    ) {
        $this->locator = $locator;
        $this->fileScopeDataProvider = $fileScopeDataProvider;
        $this->configProvider = $configProvider;
    }

    /**
     * @param array $data
     *
     * @return array
     */
    public function execute(array $data)
    {
        $productId = (int)$this->locator->getProduct()->getId();
        $data[$productId]['attachments']['files'] =
            $this->fileScopeDataProvider->execute(
                [
                    RegistryConstants::STORE   => $this->locator->getStore()->getId(),
                    RegistryConstants::PRODUCT => $productId
                ],
                'product'
            );
        if ($this->configProvider->addCategoriesFilesToProducts()) {
            $productFileIds = [];
            foreach ($data[$productId]['attachments']['files'] as $file) {
                $productFileIds[] = $file[FileScopeInterface::FILE_ID];
            }

            $data[$productId]['categories_attachments']['categories_files'] =
                $this->fileScopeDataProvider->execute(
                    [
                        RegistryConstants::STORE => $this->locator->getStore()->getId(),
                        RegistryConstants::PRODUCT => $this->locator->getProduct()->getId(),
                        RegistryConstants::PRODUCT_CATEGORIES => $this->locator->getProduct()->getCategoryIds(),
                        RegistryConstants::EXCLUDE_FILES => $productFileIds
                    ],
                    'productCategories'
                );
        }

        return $data;
    }
}
