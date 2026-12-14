<?php
/**
 * Mirasvit
 *
 * This source file is subject to the Mirasvit Software License, which is available at https://mirasvit.com/license/.
 * Do not edit or add to this file if you wish to upgrade the to newer versions in the future.
 * If you wish to customize this module for your needs.
 * Please refer to http://www.magentocommerce.com for more information.
 *
 * @category  Mirasvit
 * @package   mirasvit/module-optimize
 * @version   2.1.21
 * @copyright Copyright (C) 2025 Mirasvit (https://mirasvit.com/)
 */


declare(strict_types=1);

namespace Mirasvit\OptimizeImage\Plugin;

use Mirasvit\OptimizeImage\Model\ConfigProvider;
use Mirasvit\OptimizeImage\Service\WebpService;

class ReplaceWebpInProductModelPlugin
{
    private $webpService;

    private $configProvider;

    public function __construct(
        WebpService $webpService,
        ConfigProvider $configProvider
    ) {
        $this->webpService    = $webpService;
        $this->configProvider = $configProvider;
    }

    public function afterGetImage($subject, $imageUrl)
    {
        if (!$imageUrl || !$this->configProvider->isWebpEnabled()) {
            return $imageUrl;
        }

        return $this->webpService->getImageWebpUrl($imageUrl);
    }
}
