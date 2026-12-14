<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Helper\Cache;

/**
 * Class AbstractCache
 * @package Wyomind\ElasticsearchCore\Helper\Cache
 * Not used yet
 */
abstract class AbstractCache
{

    /**
     * @param $key
     * @param $value
     * @return mixed
     */
    abstract public function put($key, $value);

    /**
     * @param $key
     * @return mixed
     */
    abstract public function get($key);
}
