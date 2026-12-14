<?php

namespace MageMe\Core\Block;

use MageMe\Core\Helper\AssetHelper;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Registry;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

class Init extends Template
{
    /**
     * @var string
     */
    protected $_template = 'MageMe_Core::loader.phtml';

    /**
     * @var string
     */
    protected $cssTemplate = 'MageMe_Core::inline_css.phtml';

    /**
     * @var string
     */
    protected $registryBlockName = 'mm_loader_block';

    /**
     * @var Registry
     */
    protected $registry;

    /**
     * @var AssetHelper
     */
    protected $assetHelper;

    /**
     * @var bool
     */
    protected $useRegistry;

    /**
     * @param Registry $registry
     * @param Context $context
     * @param AssetHelper $assetHelper
     * @param array $data
     * @param bool $useRegistry
     */
    public function __construct(
        Registry    $registry,
        Context     $context,
        AssetHelper $assetHelper,
        array       $data = [],
        bool        $useRegistry = true
    )
    {
        parent::__construct($context, $data);
        $this->registry    = $registry;
        $this->assetHelper = $assetHelper;
        $this->useRegistry = $useRegistry;
    }

    /**
     * @return Registry
     */
    public function getRegistry(): Registry
    {
        return $this->registry;
    }

    /**
     * @return string
     */
    public function getRegistryBlockName(): string
    {
        return $this->registryBlockName;
    }

    /**
     * @return string
     */
    public function getCssTemplate(): string
    {
        return $this->cssTemplate;
    }

    /**
     * @param string $filePath
     * @return string
     */
    public function getAssetContent(string $filePath): string
    {
        try {
            return $this->assetHelper->getContent($filePath);
        } catch (LocalizedException $e) {
            return '';
        }
    }

    /**
     * @inheritDoc
     */
    public function toHtml()
    {
        if ($this->useRegistry) {
            if ($this->registry->registry($this->getRegistryBlockName())) return '';
            $this->registry->register($this->getRegistryBlockName(), true);
        }
        return parent::toHtml();
    }

    /**
     * @param string $link
     * @return string
     * @throws LocalizedException
     */
    public function getInlineCss(string $link): string
    {
        $registry = $this->getRegistry();
        if ($this->useRegistry && $registry->registry($link)) return '';
        $css       = preg_replace_callback(
            '/url\((\.\.\/\.\.\/images\/[^)]+)\)/',
            function ($matches) use ($link) {
                $imagePath = explode('::', $link)[0] . '::' . str_replace('../../', '', $matches[1]);
                return 'url(' . $this->getViewFileUrl($imagePath) . ')';
            },
            $this->getAssetContent($link)
        );
        $inlineCss = $this->getLayout()->createBlock(Template::class,
            null, [
                'data' => ['css' => $css],
            ])
            ->setTemplate($this->getCssTemplate());
        if ($this->useRegistry) $registry->register($link, true);
        return $inlineCss->toHtml();
    }
}