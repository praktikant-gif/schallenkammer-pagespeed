<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Block\Product;

use Amasty\ProductAttachment\Controller\Adminhtml\RegistryConstants;
use Amasty\ProductAttachment\Model\ConfigProvider;
use Amasty\ProductAttachment\Model\Customer\CustomerGroupIdProvider;
use Amasty\ProductAttachment\Model\File\FileScope\FileScopeDataProvider;
use Amasty\ProductAttachment\ViewModel\Attachment\Renderer;
use Amasty\ProductAttachment\ViewModel\Attachment\RendererFactory;
use Magento\Customer\Model\Session;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;

class AttachmentsTab extends Template
{
    /**
     * @var string
     */
    protected $_template = 'Amasty_ProductAttachment::attachments.phtml';

    /**
     * @var Renderer
     */
    private $renderer;

    public function __construct(
        private readonly ConfigProvider $configProvider,
        private readonly FileScopeDataProvider $fileScopeDataProvider,
        ?Session $customerSession, //@deprecated
        private readonly Registry $registry,
        Template\Context $context,
        RendererFactory $rendererFactory,
        array $data = [],
        private ?CustomerGroupIdProvider $customerGroupIdProvider = null
    ) {
        parent::__construct($context, $data);
        $this->customerGroupIdProvider ??= ObjectManager::getInstance()->get(CustomerGroupIdProvider::class);
        $this->renderer = $rendererFactory->create(['block' => $this]);
        $this->setData('sort_order', $this->configProvider->getBlockSortOrder());
    }

    /**
     * @inheritdoc
     */
    public function toHtml()
    {
        if (!$this->configProvider->isEnabled() || !$this->configProvider->isBlockEnabled()) {
            return '';
        }
        if (($this->configProvider->getBlockCustomerGroups() !== '') && $this->isCustomerGroupValid()) {
            return '';
        }

        $this->setTitle($this->configProvider->getBlockTitle());

        return parent::toHtml();
    }

    /**
     * @return bool
     */
    public function getBlockTitle()
    {
        return false;
    }

    /**
     * @return \Amasty\ProductAttachment\Api\Data\FileInterface[]|bool
     */
    public function getAttachments()
    {
        if ($product = $this->registry->registry('current_product')) {
            return $this->fileScopeDataProvider->execute(
                [
                    RegistryConstants::PRODUCT => $product->getId(),
                    RegistryConstants::STORE => $this->_storeManager->getStore()->getId(),
                    RegistryConstants::EXTRA_URL_PARAMS => [
                        'product' => (int)$product->getId()
                    ]
                ],
                'frontendProduct'
            );
        }

        return false;
    }

    /**
     * @return bool
     */
    public function isShowIcon()
    {
        return $this->configProvider->isShowIcon();
    }

    /**
     * @return bool
     */
    public function isShowFilesize()
    {
        return $this->configProvider->isShowFilesize();
    }

    /**
     * @return string
     */
    public function getWidgetType()
    {
        return 'tab';
    }

    public function getRenderer(): Renderer
    {
        return $this->renderer;
    }

    /**
     * @return bool
     */
    public function isCustomerGroupValid(): bool
    {
        return !in_array(
            $this->customerGroupIdProvider->getGroupId(),
            explode(',', $this->configProvider->getBlockCustomerGroups())
        );
    }
}
