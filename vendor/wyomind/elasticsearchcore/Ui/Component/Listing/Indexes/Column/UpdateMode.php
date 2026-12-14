<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Ui\Component\Listing\Indexes\Column;

use Magento\Framework\Data\OptionSourceInterface;
use Wyomind\ElasticsearchCore\Helper\Indexer;

/**
 * Class UpdateMode
 * @package Wyomind\ElasticsearchCore\Ui\Component\Listing\Indexes\Column
 */
class UpdateMode implements OptionSourceInterface
{
    /**
     * @var array
     */
    protected $options;

    /**
     * Get the options as array
     * @return array
     */
    public function toOptionArray()
    {
        if ($this->options === null) {
            $this->options = [
                ['label' => __('On Save'), 'value' => Indexer::UPDATE_MODE_ON_SAVE],
                ['label' => __('By Schedule'), 'value' => Indexer::UPDATE_MODE_BY_SCHEDULE]
            ];
        }

        return $this->options;
    }
}
