<?php

declare(strict_types=1);

/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Icon\FileType\Processor;

interface TypeProcessorInterface
{
    public function getIcon(?string $ext): string;

    public function getIconAlt(?string $ext): string;
}
