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


use MageMe\Core\Helper\ConfigHelper as CoreConfigHelper;
use MageMe\WebForms\Block\Form\Element\Field\AbstractField;
use MageMe\WebForms\Block\Form\Element\Field\Tooltip;
use MageMe\WebForms\Helper\ConfigHelper;
use MageMe\WebForms\Helper\TranslationHelper;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 *
 */
class Wysiwyg extends AbstractField
{
    /**
     * Block's template
     * @var string
     */
    protected $_template = self::TEMPLATE_PATH . 'wysiwyg.phtml';

    /**
     * @var CoreConfigHelper
     */
    protected $coreConfigHelper;

    /**
     * Wysiwyg constructor.
     *
     * @param ConfigHelper $configHelper
     * @param TranslationHelper $translationHelper
     * @param Tooltip $tooltipBlock
     * @param CoreConfigHelper $coreConfigHelper
     * @param Context $context
     * @param array $data
     */
    public function __construct(
        ConfigHelper      $configHelper,
        TranslationHelper $translationHelper,
        Tooltip           $tooltipBlock,
        CoreConfigHelper  $coreConfigHelper,
        Context           $context,
        array             $data = []
    )
    {
        parent::__construct($configHelper, $translationHelper, $tooltipBlock, $context, $data);
        $this->coreConfigHelper = $coreConfigHelper;
    }

    /**
     * @inheritDoc
     */
    public function getFieldClass(): string
    {
        return 'mceEditor validate-hidden ' . parent::getFieldClass();
    }

    /**
     * @inheritDoc
     * @throws LocalizedException
     */
    public function toHtml(): string
    {
        $html = parent::toHtml();

        /** @var Template $editor */
        $editor = $this->getLayout()->createBlock('Magento\Framework\View\Element\Template',
            null, [
                'data' => [
                    'field_uid' => $this->getFieldId()
                ]
            ])
            ->setTemplate('MageMe_WebForms::form/element/field/type/wysiwyg/editor.phtml');
        $html   .= $editor->toHtml();

        return $html;
    }
}
