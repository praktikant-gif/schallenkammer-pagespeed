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


namespace Mirasvit\OptimizeImage\Preference\Magento\Catalog\Model\Product\Gallery;


use Magento\Framework\App\ObjectManager;
use Mirasvit\OptimizeImage\Service\CleanupService;

class UpdateHandler extends \Magento\Catalog\Model\Product\Gallery\UpdateHandler
{
    protected function removeDeletedImages(array $files)
    {
        $cleanupService = ObjectManager::getInstance()->get(CleanupService::class);
        $catalogPath    = $this->mediaConfig->getBaseMediaPath();

        foreach ($files as $file) {
            $cleanupService->deleteGeneratedImages(
                $this->mediaDirectory->getAbsolutePath($catalogPath . '/' . $file)
            );
        }

        return parent::removeDeletedImages($files);
    }
}
