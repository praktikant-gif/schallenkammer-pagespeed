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

namespace MageMe\WebForms\Block\Adminhtml\Result\Element;

use MageMe\WebForms\Model\Field\Type\Gallery as GalleryModel;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\Data\Form\Element\CollectionFactory;
use Magento\Framework\Data\Form\Element\Factory;
use Magento\Framework\Escaper;

class Gallery extends AbstractElement
{
    const TYPE = 'gallery';

    public function __construct(
        Factory $factoryElement,
        CollectionFactory $factoryCollection,
        Escaper $escaper,
        $data = []
    ) {
        parent::__construct($factoryElement, $factoryCollection, $escaper, $data);
        $this->setType(self::TYPE);
        $this->setExtType(self::TYPE);
    }

    public function getElementHtml(): string
    {
        $htmlId = $this->getHtmlId();
        $isMultiselect = $this->getData('is_multiselect');
        $elementName = $isMultiselect ? $this->getName() . '[]' : $this->getName();
        $multiple = $isMultiselect ? 'multiple' : '';

        // Hidden select element
        $selectHtml = sprintf(
            '<select id="%s" name="%s" %s %s style="display: none;">%s</select>',
            $htmlId,
            $elementName,
            $multiple,
            $this->serialize($this->getHtmlAttributes()),
            $this->getOptionsHtml()
        );

        // Thumbnail list
        $ulHtml = '<ul id="' . $htmlId . 'selector" class="thumbnails image_picker_selector">';
        $images = $this->getData(GalleryModel::IMAGES) ?: [];
        $initialLimit = (int)($this->getData('initial_limit') ?? 10);
        $showMoreButton = (bool)$this->getData('is_show_more_button');
        $count = 0;
        $values = $this->getValue();
        if (!is_array($values)) {
            $values = explode("\n", (string)$values);
        }
        foreach ($images as $image) {
            $count++;
            $selected = in_array($image['value_id'], $values) ? 'selected' : '';
            $style = $count > $initialLimit && $showMoreButton && !$selected ? 'display:none;' : '';

            $ulHtml .= sprintf(
                '<li data-value="%s" style="%s">
                    <div class="thumbnail %s" data-role="thumbnail">
                        <img class="image_picker_image" data-src="%s" src="%s" width="%d" height="%d" alt="%s" data-role="image-picker-image"/>
                        %s
                    </div>
                </li>',
                $image['value_id'],
                $style,
                $selected,
                $image['url'],
                $this->getImgPlaceholder(),
                $this->getData(GalleryModel::IMAGE_WIDTH),
                $this->getData(GalleryModel::IMAGE_HEIGHT),
                $this->_escaper->escapeHtml($image['label']),
                $this->getIsLabeled() ? '<p style="max-width: ' . $this->getData(GalleryModel::IMAGE_WIDTH) . 'px;">' . $this->_escaper->escapeHtml($image['label']) . '</p>' : ''
            );
        }
        $ulHtml .= '</ul>';

        // JavaScript initialization
        $script = sprintf(
            '<script>
                require(["imagePicker"], function() {
                    mmWebformsImagePicker.imagepicker(document.getElementById("%s"), {
                        showLabel: %s,
                        pickerId: "%sselector",
                        initialLimit: %d,
                        showMoreButton: %s,
                        imgPlaceholder: "%s",
                        showLettersNav: %s,
                        texts: {
                            popupTitle: "%s",
                            moreButton: "%s",
                            confirmButton: "%s",
                            confirmPopupClose: "%s",
                            searchInput: "%s",
                            allLetters: "%s"
                        }
                    });
                });
            </script>',
            $htmlId,
            json_encode($this->getIsLabeled()),
            $htmlId,
            $initialLimit,
            json_encode($showMoreButton),
            $this->getImgPlaceholder(),
            json_encode($this->getData('is_show_letters_nav')),
            $this->_escaper->escapeJs($this->getData('popup_title')),
            $this->_escaper->escapeJs($this->getData('more_button_text')),
            $this->_escaper->escapeJs(__('Confirm')),
            $this->_escaper->escapeJs(__('You didn\'t confirm the selection. Do you want to close the window?')),
            $this->_escaper->escapeJs(__('Search...')),
            $this->_escaper->escapeJs(__('ALL'))
        );

        return $selectHtml . $ulHtml . $script . $this->getAfterElementHtml();
    }

    private function getOptionsHtml(): string
    {
        $values = $this->getValue();
        if (!is_array($values)) {
            $values = explode("\n", (string)$values);
        }
        $html = '<option value=""></option>';
        foreach ($this->getData(GalleryModel::IMAGES) ?: [] as $image) {
            $selected = in_array($image['value_id'], $values) ? 'selected' : '';
            $html .= sprintf(
                '<option value="%s" data-img-src="%s" data-img-alt="%s" %s>%s</option>',
                $image['value_id'],
                $image['url'],
                $this->_escaper->escapeHtmlAttr($image['label']),
                $selected,
                $this->_escaper->escapeHtml($image['label'])
            );
        }
        return $html;
    }

    private function getImgPlaceholder(): string
    {
        $width = $this->getData(GalleryModel::IMAGE_WIDTH) ?: 100;
        $height = $this->getData(GalleryModel::IMAGE_HEIGHT) ?: 100;

        return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 {$width} {$height}' width='{$width}' height='{$height}'%3E%3Cstyle%3E@keyframes dot%7B0%25%7Bopacity:0.2%7D20%25%7Bopacity:1%7D100%25%7Bopacity:0.2%7D%7D circle%7Banimation:dot 1.4s infinite ease-in-out%7D circle:nth-child(2)%7Banimation-delay:0.2s%7D circle:nth-child(3)%7Banimation-delay:0.4s%7D%3C/style%3E%3Ccircle cx='" . ($width / 2 - 30) . "' cy='" . ($height / 2) . "' r='8' fill='%23cccccc'/%3E%3Ccircle cx='" . ($width / 2) . "' cy='" . ($height / 2) . "' r='8' fill='%23cccccc'/%3E%3Ccircle cx='" . ($width / 2 + 30) . "' cy='" . ($height / 2) . "' r='8' fill='%23cccccc'/%3E%3C/svg%3E";
    }

    private function getIsLabeled(): bool
    {
        return (bool)$this->getData(GalleryModel::IS_LABELED);
    }
}