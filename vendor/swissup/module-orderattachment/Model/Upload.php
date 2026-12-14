<?php

namespace Swissup\Orderattachment\Model;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Store\Model\ScopeInterface;
use Swissup\Orderattachment\Model\Attachment;

class Upload
{
    private \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory;

    private \Magento\Framework\Filesystem $fileSystem;

    private \Swissup\Orderattachment\Helper\Config $configHelper;

    public function __construct(
        \Magento\MediaStorage\Model\File\UploaderFactory $uploaderFactory,
        \Magento\Framework\Filesystem $fileSystem,
        \Swissup\Orderattachment\Helper\Config $configHelper
    ) {
        $this->uploaderFactory = $uploaderFactory;
        $this->fileSystem = $fileSystem;
        $this->configHelper = $configHelper;
    }

    /**
     * @param  array $uploadData
     * @return array
     */
    public function uploadFileAndGetInfo($uploadData)
    {
        $allowedExtensions = $this->configHelper->getAllowedFileExtensions();
        $varDirectoryPath = $this->fileSystem
            ->getDirectoryRead(DirectoryList::VAR_DIR)
            ->getAbsolutePath('orderattachment');

        $result = $this->uploaderFactory
            ->create(['fileId' => $uploadData])
            ->setAllowedExtensions(explode(',', $allowedExtensions))
            ->setAllowRenameFiles(true)
            ->setFilesDispersion(true)
            ->save($varDirectoryPath);

        return $result;
    }
}
