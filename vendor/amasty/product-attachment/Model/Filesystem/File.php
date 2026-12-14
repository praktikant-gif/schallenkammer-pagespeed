<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Filesystem;

use Amasty\ProductAttachment\Controller\Adminhtml\RegistryConstants;
use Amasty\ProductAttachment\Model\Icon\ResourceModel\Icon;
use Magento\Downloadable\Helper\Download;
use Magento\Downloadable\Helper\DownloadFactory as DownloadHelperFactory;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Math\Random;

class File
{
    /**
     * @var WriteInterface
     */
    private WriteInterface $mediaDirectory;

    /**
     * @var ?DownloadHelperFactory
     */
    private ?DownloadHelperFactory $downloadHelperFactory;

    public function __construct(
        readonly Filesystem $filesystem,
        private readonly UploadFileDataFactory $uploadFileDataFactory,
        readonly Download $downloadHelper, //@deprecated
        private readonly Icon $iconResource,
        private readonly Random $random,
        ?DownloadHelperFactory $downloadHelperFactory = null
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
        $this->downloadHelperFactory = $downloadHelperFactory
            ?? ObjectManager::getInstance()->get(DownloadHelperFactory::class);
    }

    /**
     * @param string $filename
     * @param string $directoryCode
     *
     * @return bool|string
     * @throws LocalizedException
     */
    public function getFilePath($filename, $directoryCode)
    {
        $this->checkDirectoryCode($directoryCode);

        $file = Directory::DIRECTORY_CODES[$directoryCode] . DIRECTORY_SEPARATOR . $filename;
        if (!$this->mediaDirectory->isExist($file)) {

            return false;
        }

        return $file;
    }

    /**
     * @param UploadFileData $fileData
     * @param string $directoryCode
     * @param bool $checkExtension
     * @param int $importId
     *
     * @return UploadFileData|bool
     * @throws LocalizedException
     */
    public function save(UploadFileData &$fileData, $directoryCode, $checkExtension = true, $importId = 0)
    {
        $this->checkDirectoryCode($directoryCode);
        //phpcs:ignore
        $ext = strtolower(pathinfo($fileData->getTmpFileName(), PATHINFO_EXTENSION));
        $newName = $this->random->getUniqueHash();
        $allowedExtensions = array_merge(
            $this->iconResource->getAllowedExtensions(),
            RegistryConstants::ICON_EXTENSIONS
        );

        if (!in_array($ext, $allowedExtensions) && $checkExtension) {
            throw new LocalizedException(__('Disallowed Extension'));
        }
        if ($directoryCode !== Directory::IMPORT) {
            $newPath = Directory::DIRECTORY_CODES[$directoryCode];
        } else {
            $newPath = Directory::DIRECTORY_CODES[$directoryCode] . DIRECTORY_SEPARATOR . (int)$importId;
        }

        $newNameWithPath = $newPath . DIRECTORY_SEPARATOR . $newName . '.' . $ext;

        try {
            if ($this->mediaDirectory->isFile($fileData->getTmpFileName())) {
                $oldPath = $fileData->getTmpFileName();
            } else {
                $oldPath = Directory::DIRECTORY_CODES[Directory::TMP_DIRECTORY]
                    . DIRECTORY_SEPARATOR . $fileData->getTmpFileName();
            }
            if (!$this->mediaDirectory->isDirectory($newPath)) {
                $this->mediaDirectory->create($newPath);
            }

            $this->mediaDirectory->copyFile(
                $oldPath,
                $newNameWithPath
            );
        } catch (\Magento\Framework\Exception\FileSystemException $e) {
            $this->mediaDirectory->delete($oldPath);

            return false;
        }
        $this->mediaDirectory->delete($oldPath);
        $fileStat = $this->mediaDirectory->stat($newNameWithPath);
        $fileData->setFileName($newName);
        $fileData->setExtension($ext);
        $fileData->setFileSize($fileStat['size']);

        $downloadHelper = $this->downloadHelperFactory->create();
        $downloadHelper->setResource($newNameWithPath);
        $fileData->setMimeType($downloadHelper->getContentType());

        return $fileData;
    }

    public function deleteFile($file, $directoryCode)
    {
        $this->checkDirectoryCode($directoryCode);
        if ($this->mediaDirectory->isFile(Directory::DIRECTORY_CODES[$directoryCode] . DIRECTORY_SEPARATOR . $file)
            && strpos($file, '..') === false) {
            $this->mediaDirectory->delete(
                Directory::DIRECTORY_CODES[$directoryCode] . DIRECTORY_SEPARATOR . $file
            );
        }
    }

    /**
     * @param string $directoryCode
     *
     * @throws LocalizedException
     */
    private function checkDirectoryCode($directoryCode)
    {
        if (!array_key_exists($directoryCode, Directory::DIRECTORY_CODES)) {
            throw new LocalizedException(__('Directory Code doesn\'t exist.'));
        }
    }

    /**
     * @return \Amasty\ProductAttachment\Model\Filesystem\UploadFileData
     */
    public function getUploadFileData()
    {
        return $this->uploadFileDataFactory->create();
    }
}
