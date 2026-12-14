<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Helper;

/**
 * Interface ConfigInterface
 * @package Wyomind\ElasticsearchCore\Helper
 */
interface ConfigInterface
{
    /**
     * @param null $scopeId
     * @return mixed
     */
    public function getCompatibility($scopeId = null);
}
