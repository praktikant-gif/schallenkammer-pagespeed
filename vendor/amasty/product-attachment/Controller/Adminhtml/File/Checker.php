<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Controller\Adminhtml\File;

use Amasty\ProductAttachment\Controller\Adminhtml\File;
use Amasty\ProductAttachment\Model\Icon\GetIconForFile;
use Amasty\ProductAttachment\Model\Icon\ResourceModel\Icon;
use Magento\Backend\App\Action;
use Magento\Downloadable\Helper\Download as DownloadHelper;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Controller\Result\Json;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Filesystem\Io\File as FileSystem;

class Checker extends File
{
    /**
     * @var ?FileSystem
     */
    private ?FileSystem $filesystem;

    public function __construct(
        readonly Action\Context $context,
        private readonly DownloadHelper $downloadHelper,
        private readonly Icon $iconResource,
        private readonly GetIconForFile $getIconForFile,
        ?FileSystem $filesystem = null
    ) {
        parent::__construct($context);

        $this->filesystem = $filesystem ?? ObjectManager::getInstance()->get(FileSystem::class);
    }

    public function execute(): Json
    {
        /** @var Json $resultJson */
        $resultJson = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        if ($url = trim($this->getRequest()->getParam('url', ''))) {
            try {
                $this->downloadHelper->setResource($url, DownloadHelper::LINK_TYPE_URL);
                $fileInfo = $this->filesystem->getPathInfo(trim($this->downloadHelper->getFilename(), '"'));
                $file = [
                    'filename' => $fileInfo['filename'],
                    'file_extension' => $fileInfo['extension'] ?? '',
                ];

                $allowedExtensions = $this->iconResource->getAllowedExtensions();
                if (in_array($file['file_extension'], $allowedExtensions)) {
                    $file['previewUrl'] = $this->getIconForFile->byFileExtension($file['file_extension']) ?: false;
                    $jsonData = [
                        'status' => 'success',
                        'message' => __('Success'),
                        'file' => $file
                    ];
                } else {
                    $jsonData = ['status' => 'error', 'message' => 'Disallowed Extension'];
                }
            } catch (\Throwable $e) {
                $message = 'The provided URL "' . $url . '" is invalid. Please check it and try again.';
                $jsonData = ['status' => 'error', 'message' => $message];
            }
        } else {
            $jsonData = ['status' => 'error', 'message' => __('Empty Url')];
        }

        return $resultJson->setData($jsonData);
    }
}
