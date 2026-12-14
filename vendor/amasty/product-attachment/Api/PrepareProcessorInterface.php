<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Api;

interface PrepareProcessorInterface
{
    public const ICON = 'icon';
    public const FILE = 'file';
    public const PAGE_LINK = 'page_link';

    /**
     * @return array
     */
    public function execute(): array;
}
