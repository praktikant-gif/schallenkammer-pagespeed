<?php

namespace Wyomind\ElasticsearchLayeredNavigation\Model\Config\Source;

use Wyomind\ElasticsearchLayeredNavigation\Helper\Config;

class AttributeIdentifier extends \Magento\Eav\Model\Entity\Attribute\Source\AbstractSource
{
    /**
     * @return array
     */
    public function toArray()
    {
        $values = [];
        foreach ($this->toOptionArray() as $row) {
            $values[$row['value']] = $row['label'];
        }
        return $values;
    }

    /**
     * @return array
     */
    public function toOptionArray()
    {
        $ret = [
            [
                'value' => Config::CODE,
                'label' => __("Code")
            ],
            [
                'value' => Config::LABEL,
                'label' => __('Label')
            ]
        ];

        return $ret;
    }

    /**
     * @return array
     */
    public function getAllOptions()
    {
        return $this->toOptionArray();
    }
}
