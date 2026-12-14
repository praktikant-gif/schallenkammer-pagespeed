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

class Swatches extends SelectCheckbox
{
    /**
     * Block's template
     * @var string
     */
    protected $_template = self::TEMPLATE_PATH . 'swatches.phtml';

    /**
     * @return string
     */
    public function getFieldInputType(): string
    {
        return 'checkbox';
    }

    /**
     * @return int
     */
    public function getSwatchWidth(): int
    {
        return $this->getField()->getSwatchWidth();
    }

    /**
     * @return int
     */
    public function getSwatchHeight(): int
    {
        return $this->getField()->getSwatchHeight();
    }

    /**
     * @return string
     */
    public function getSwatchSize(): string
    {
        $size = '';
        if ($width = $this->getSwatchWidth()) {
            $size .= "width: {$width}px;";
            $size .= "max-width: inherit;";
        }
        if ($height = $this->getSwatchHeight()) {
            $size .= "height: {$height}px;";
            $size .= "line-height: {$height}px;";
        }
        return $size;
    }

    /**
     * Calculate a contrasting color (black or white) based on the given hex color
     *
     * @param string $hexColor
     * @return string
     */
    private function getContrastColor(string $hexColor): string
    {
        $hex = ltrim($hexColor, '#');

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $brightness = (($r * 299) + ($g * 587) + ($b * 114)) / 1000;

        return $brightness > 128 ? '#000000' : '#FFFFFF';
    }

    /**
     * @param array $option
     * @return string
     */
    public function getSpanStyle(array $option): string
    {
        $style = '';
        if (isset($option['color']) && $option['color']) {
            $contrastColor = $this->getContrastColor($option['color']);
            $style .= "background: {$option['color']}; color: {$contrastColor};";
        }
        $style .= $this->getSwatchSize();
        return $style;
    }

    /**
     * @return bool
     */
    public function getIsShowSelectedValues(): bool
    {
        return $this->field->getIsShowSelectedValues();
    }
}