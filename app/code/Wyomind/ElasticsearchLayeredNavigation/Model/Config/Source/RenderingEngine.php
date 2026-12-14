<?php
/**
 * Created by PhpStorm.
 * User: Paul
 * Date: 01/09/2020
 * Time: 15:53
 */

namespace Wyomind\ElasticsearchLayeredNavigation\Model\Config\Source;

class RenderingEngine extends \Magento\Eav\Model\Entity\Attribute\Source\AbstractSource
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
                'value' => '0',
                'label' => __('Magento native template engine')
            ],
            [
                'value' => '1',
                'label' => __('Full Elasticsearch template engine')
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
