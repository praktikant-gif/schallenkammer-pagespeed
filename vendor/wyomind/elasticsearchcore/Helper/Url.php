<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Helper;

use Magento\Framework\App\Helper\AbstractHelper;

/**
 * Class Url
 * @package Wyomind\ElasticsearchCore\Helper
 */
class Url extends AbstractHelper
{
    /**
     *
     */
    const MANAGE_INDEXES = 'elasticsearchcore/indexes/index';
    /**
     *
     */
    const RUN_URL = 'elasticsearchcore/indexes/run';
    /**
     *
     */
    const RUN_AS_CRON_URL = 'elasticsearchcore/indexes/runascron';
    /**
     *
     */
    const RUN_BACKLOG_URL = 'elasticsearchcore/indexes/runbacklog';
    /**
     *
     */
    const FLUSH_URL = 'elasticsearchcore/indexes/flush';
    /**
     *
     */
    const RAW_DATA_URL = 'elasticsearchcore/browse/raw';
    /**
     *
     */
    const TEST_CALLBACK_URL = 'elasticsearchcore/tools/testServers';
    /**
     *
     */
    const TEST_ANALYZER_CALLBACK_URL = 'elasticsearchcore/tools/testServers';
}
