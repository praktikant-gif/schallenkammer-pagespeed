<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Block\Form\Element\Field\Type;


use MageMe\WebForms\Api\Data\FileDropzoneInterface;
use MageMe\WebForms\Block\Form\Element\Field\Tooltip;
use MageMe\WebForms\Helper\ConfigHelper;
use MageMe\WebForms\Helper\FileHelper;
use MageMe\WebForms\Helper\TranslationHelper;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\View\Element\Template\Context;

class Image extends File
{
    /**
     * @var int
     */
    protected $thumbnailWidth = 100;
    /**
     * @var int
     */
    protected $thumbnailHeight = 100;

    /**
     * @param ConfigHelper $configHelper
     * @param TranslationHelper $translationHelper
     * @param Tooltip $tooltipBlock
     * @param ScopeConfigInterface $scopeConfig
     * @param FileHelper $fileHelper
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        ConfigHelper         $configHelper,
        TranslationHelper    $translationHelper,
        Tooltip              $tooltipBlock,
        ScopeConfigInterface $scopeConfig,
        FileHelper           $fileHelper,
        Context              $context,
        array                $data = []
    )
    {
        parent::__construct($configHelper, $translationHelper, $tooltipBlock, $fileHelper, $context, $data);
        try {
            $storeId = $this->_storeManager->getStore()->getId();
        } catch (NoSuchEntityException $e) {
            $storeId = null;
        }
        $this->thumbnailWidth  = $this->configHelper->getImagesGridThumbnailWidth($storeId);
        $this->thumbnailHeight = $this->configHelper->getImagesGridThumbnailHeight($storeId);
    }

    /**
     * @inheritdoc
     */
    public function getFilePreviewHtml(FileDropzoneInterface $file): string
    {
        $thumbnail = $file->getThumbnail(100);
        if (!$thumbnail) {
            return parent::getFilePreviewHtml($file);
        }
        return '<a class="webforms-image-box webforms-file-link" href="' . $file->getDownloadLink(false) . '">
                    <figure>
                        <p><img src="' . $file->getThumbnail($this->thumbnailWidth, $this->thumbnailHeight) . '"/></p>
                        <figcaption>' . $file->getName() . ' <span>[' . $file->getSizeText() . ']</span></figcaption>
                    </figure>
                </a>';
    }

}
