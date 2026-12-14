<?php
namespace MageMe\Core\Helper;

use Magento\Framework\View\Asset\Repository as AssetRepository;
use Magento\Framework\Exception\LocalizedException;
use Exception;

class AssetHelper
{
    /**
     * @var AssetRepository
     */
    protected $assetRepository;

    /**
     * @param AssetRepository $assetRepository
     */
    public function __construct(
        AssetRepository $assetRepository
    ) {
        $this->assetRepository = $assetRepository;
    }

    /**
     * Get static file content
     *
     * @param string $filePath
     * @return string
     * @throws LocalizedException
     */
    public function getContent(string $filePath): string
    {
        $asset = $this->assetRepository->createAsset($filePath);
        try {
            $file = $asset->getSourceFile();
            $content = file_get_contents($file);
        } catch (Exception $e) {
            throw new LocalizedException(__('Unable to read file: %1', $filePath));
        }
        return $content;
    }
}