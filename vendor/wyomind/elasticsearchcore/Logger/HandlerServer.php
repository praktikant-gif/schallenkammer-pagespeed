<?php
/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */

namespace Wyomind\ElasticsearchCore\Logger;

use Magento\Framework\Logger\Handler\Base;
use Monolog\Logger;

/**
 * Log handler for Wyomind_Framework
 */
class HandlerServer extends Base
{
    /**
     * The log file name
     * @var string
     */
    public $fileName = '/var/log/Wyomind_ElasticsearchCore_Server_Status.log';

    /**
     * The log level
     * @var integer
     */
    public $loggerType = Logger::NOTICE;
}
