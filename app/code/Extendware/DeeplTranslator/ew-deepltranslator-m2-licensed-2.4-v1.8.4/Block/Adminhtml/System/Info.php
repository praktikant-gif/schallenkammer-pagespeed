<?php
declare(strict_types=1);
namespace Extendware\DeeplTranslator\Block\Adminhtml\System;

use Extendware\DeeplTranslator\Helper\Data as DeeplHelper;
use Extendware\DeeplTranslator\Model\Client\DeeplTranslator as DeeplTranslatorApi;
use Magento\Backend\Block\Context;
use Magento\Backend\Model\Auth\Session;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Filesystem;
use Magento\Framework\Module\Dir;
use Magento\Framework\View\Helper\Js;
use Psr\Log\LoggerInterface;

class Info extends \Magento\Config\Block\System\Config\Form\Fieldset
{
    /**
     * @var Dir
     */
    private $dir;
    /**
     * @var Filesystem
     */
    private $filesystem;
    /**
     * @var DeeplHelper
     */
    private $deeplHelper;
    /**
     * @var DeeplTranslatorApi
     */
    private $deeplTranslatorApi;
    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Info constructor.
     *
     * @param Filesystem $filesystem
     * @param Dir $dir
     * @param DeeplHelper $deeplHelper
     * @param DeeplTranslatorApi $deeplTranslatorApi
     * @param LoggerInterface $logger
     * @param Context $context
     * @param Session $authSession
     * @param Js $jsHelper
     * @param array $data
     */
    public function __construct(
        Filesystem $filesystem,
        Dir $dir,
        DeeplHelper $deeplHelper,
        DeeplTranslatorApi $deeplTranslatorApi,
        LoggerInterface $logger,
        \Magento\Backend\Block\Context $context,
        \Magento\Backend\Model\Auth\Session $authSession,
        \Magento\Framework\View\Helper\Js $jsHelper,
        array $data = []
    ) {
        try {
            $secureRenderer = $context->getLayout()->createBlock(\Magento\Framework\View\Helper\SecureHtmlRenderer::class);
            parent::__construct($context, $authSession, $jsHelper, $data, $secureRenderer);
        } catch (\Exception $e) {
            parent::__construct($context, $authSession, $jsHelper, $data);
        }
        $this->filesystem = $filesystem;
        $this->dir = $dir;
        $this->deeplHelper = $deeplHelper;
        $this->deeplTranslatorApi = $deeplTranslatorApi;
        $this->logger = $logger;
    }

    /**
     * @param AbstractElement $element
     *
     * @return string
     */
    public function render(AbstractElement $element): string
    {
        $html = '';
        $moduleName = $this->getModuleName();
        $deeplLogo = $this->getViewFileUrl(sprintf('%s::images/logo.png', $moduleName));
        $html .= '<div style="display: flex; align-items: start; margin-bottom: 2rem">';
        $html .= '<a href="https://www.deepl.com/" target="_blank"><img style="display: block;" width="200" src="' . $deeplLogo . '" /></a>';
        $modulePath = $this->dir->getDir($moduleName);
        $file = file_get_contents(sprintf('%s/composer.json', $modulePath));
        if ($file) {
            $data = json_decode($file, true);
            if (isset($data['version']) && (!empty($data['version']))) {
                $html .= sprintf('<span style="flex:1; text-align: right">Module version: %s</span>', $data['version']);
            }
        }
        $html .= '</div>';

        try {
            if ($this->deeplHelper->getDeeplTranslatorApiKey() && $this->deeplTranslatorApi->availableLanguages()) {
                $html .= '<h2 style="text-align: left;">Below are the current supported languages:</h2>';
                $html .= '<ul style="display: block;">';
                foreach ($this->deeplTranslatorApi->availableLanguages() as $language) {
                    $languageName = $language['name'];
                    $languageCode = $language['language'];
                    $html .= '<li style="display: inline-block; width: 30%;">';
                    $html .= '<strong>' . $languageName . ' : </strong>';
                    $html .= '<span>' . $languageCode . '</span>';
                    $html .= '</li>';
                }
                $html .= '</ul>';
            }
        } catch (\Exception $e) {
            $this->logger->debug($e->getMessage());
        }

        // deepl Usage information start
        try {
            if ($this->deeplHelper->getDeeplTranslatorApiKey() && $this->deeplTranslatorApi->getDeeplUsageInformation()) {
                $usage = $this->calcDeeplUsage($this->deeplTranslatorApi->getDeeplUsageInformation());
                $html .= $this->getLayout()->createBlock('\Magento\Framework\View\Element\Template')
                    ->setTemplate('Extendware_DeeplTranslator::info.phtml')
                    ->setUsage($usage)
                    ->toHtml();
            }
        } catch (\Exception $e) {
            $this->logger->debug($e->getMessage());
        }
        // deepl Usage information end

        return $html;
    }

    public function calcDeeplUsage(array $usage): array
    {
        $characterCount = $usage['character_count'];
        $characterLimit = $usage['character_limit'];

        $usage['filled_percent'] = (int) ceil(($characterCount / $characterLimit) * 100);
        $usage['pending_character'] = $characterLimit - $characterCount;
        $usage['pending_percent'] = 100 - $usage['filled_percent'];

        return $usage;
    }

}
