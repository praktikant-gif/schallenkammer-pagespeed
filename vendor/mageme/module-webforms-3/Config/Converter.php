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

namespace MageMe\WebForms\Config;


use DOMNode;
use DOMXPath;
use Magento\Framework\Config\ConverterInterface;

class Converter implements ConverterInterface
{

    /**
     * @inheritDoc
     */
    public function convert($source): array
    {
        $xpath = new DOMXPath($source);
        return [
            'field_types'   => $this->convertFieldTypes($xpath),
            'captcha_types' => $this->convertCaptchaTypes($xpath),
        ];
    }

    /**
     * Convert methods xml tree to array
     *
     * @param DOMXPath $xpath
     * @return array
     */
    protected function convertFieldTypes(DOMXPath $xpath): array
    {
        $fieldTypes = [];

        /** @var DOMNode $type */
        foreach ($xpath->query('/webforms/field_types/type') as $type) {
            $typeArray = [];

            $typeAttributes          = $type->attributes;
            $id                      = $typeAttributes->getNamedItem('id')->nodeValue;
            $typeArray['order']      = $typeAttributes->getNamedItem('order')->nodeValue;
            $typeArray['category']   = 'Other';
            $typeArray['value']      = null;
            $typeArray['logic']      = false;
            $typeArray['attributes'] = [];

            /** @var DOMNode $typeSubNode */
            foreach ($type->childNodes as $typeSubNode) {
                if ($typeSubNode->nodeType != XML_ELEMENT_NODE) {
                    continue;
                }
                switch ($typeSubNode->nodeName) {
                    case 'label':
                        $typeArray['label'] = $typeSubNode->nodeValue;
                        break;
                    case 'category':
                        $typeArray['category'] = $typeSubNode->nodeValue;
                        break;
                    case 'value':
                        $typeArray['value'] = $typeSubNode->nodeValue;
                        break;
                    case 'logic':
                        $typeArray['logic'] = $typeSubNode->nodeValue;
                        break;
                    case 'model':
                        $typeArray['model'] = $typeSubNode->nodeValue;
                        break;
                    case 'attributes':

                        /** @var DOMNode $attributeNode */
                        foreach ($typeSubNode->childNodes as $attributeNode) {
                            if ($attributeNode->nodeType != XML_ELEMENT_NODE) {
                                continue;
                            }
                            $typeArray['attributes'][] = $attributeNode->attributes->getNamedItem('name')->nodeValue;
                        }
                        break;
                    default:
                        break;
                }
            }

            $fieldTypes[$id] = $typeArray;
        }
        uasort($fieldTypes, [$this, '_compareTypesByOrder']);
        $config = [];
        foreach ($fieldTypes as $id => $data) {
            $config[$id] = [
                'label'      => $data['label'],
                'model'      => $data['model'],
                'category'   => $data['category'],
                'value'      => $data['value'],
                'logic'      => $data['logic'],
                'attributes' => $data['attributes'],
            ];
        }
        return $config;
    }

    /**
     * @param DOMXPath $xpath
     * @return array
     */
    protected function convertCaptchaTypes(DOMXPath $xpath): array
    {
        $captchaTypes = [];
        /** @var DOMNode $type */
        foreach ($xpath->query('/webforms/captcha_types/type') as $type) {
            $typeArray = [];

            $typeAttributes        = $type->attributes;
            $id                    = $typeAttributes->getNamedItem('id')->nodeValue;
            $typeArray['order']    = $typeAttributes->getNamedItem('order')->nodeValue;
            $typeArray['category'] = 'Other';
            $typeArray['config']   = [];

            /** @var DOMNode $typeSubNode */
            foreach ($type->childNodes as $typeSubNode) {
                if ($typeSubNode->nodeType != XML_ELEMENT_NODE) {
                    continue;
                }
                switch ($typeSubNode->nodeName) {
                    case 'label':
                        $typeArray['label'] = $typeSubNode->nodeValue;
                        break;
                    case 'category':
                        $typeArray['category'] = $typeSubNode->nodeValue;
                        break;
                    case 'model':
                        $typeArray['model'] = $typeSubNode->nodeValue;
                        break;
                    case 'config':

                        /** @var DOMNode $configNode */
                        foreach ($typeSubNode->childNodes as $configNode) {
                            switch ($configNode->nodeName) {
                                case 'options':
                                    $name  = $configNode->attributes->getNamedItem('name')->nodeValue;
                                    $label = $configNode->attributes->getNamedItem('label')->nodeValue;
                                    $value = [];
                                    foreach ($configNode->childNodes as $optionNode) {
                                        if ($optionNode->nodeType != XML_ELEMENT_NODE) {
                                            continue;
                                        }
                                        $subLabel = '';
                                        $subValue = '';
                                        foreach ($optionNode->childNodes as $optionSubNode) {
                                            if ($optionSubNode->nodeType != XML_ELEMENT_NODE) {
                                                continue;
                                            }
                                            switch ($optionSubNode->nodeName) {
                                                case 'label':
                                                    $subLabel = $optionSubNode->nodeValue;
                                                    break;
                                                case 'value':
                                                    $subValue = $optionSubNode->nodeValue;
                                                    break;
                                                default:
                                                    break;
                                            }
                                        }
                                        $value[] = [
                                            'label' => $subLabel,
                                            'value' => $subValue,
                                        ];
                                    }
                                    $typeArray['config'][$name] = [
                                        'label' => $label,
                                        'value' => $value,
                                    ];
                                    break;
                                default:
                                    break;
                            }
                        }
                        break;
                    default:
                        break;
                }
            }

            $captchaTypes[$id] = $typeArray;
        }
        uasort($captchaTypes, [$this, '_compareTypesByOrder']);
        $config = [];
        foreach ($captchaTypes as $id => $data) {
            $config[$id] = [
                'label'    => $data['label'],
                'model'    => $data['model'],
                'category' => $data['category'],
                'config'   => $data['config'],
            ];
        }
        return $config;
    }

    /**
     * Compare sort order of field types
     *
     * @SuppressWarnings(PHPMD.UnusedPrivateMethod) Used in callback.
     *
     * @param array $left
     * @param array $right
     * @return int
     */
    private function _compareTypesByOrder(array $left, array $right): int
    {
        return $left['order'] - $right['order'];
    }
}
