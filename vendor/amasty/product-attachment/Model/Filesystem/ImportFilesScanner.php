<?php
/**
 * @author Amasty Team
 * @copyright Copyright (c) Amasty (https://www.amasty.com)
 * @package Product Attachments Base for Magento 2
 */

namespace Amasty\ProductAttachment\Model\Filesystem;

use Amasty\Base\Helper\Deploy;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Component\ComponentRegistrar;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Io\File;

class ImportFilesScanner
{
    /**
     * @var \Magento\Framework\Filesystem\Directory\WriteInterface
     */
    private $mediaDirectory;

    /**
     * @var File
     */
    private $file;

    /**
     * @var Deploy
     */
    private $deploy;

    /**
     * @var ComponentRegistrar
     */
    private $componentRegistrar;

    public function __construct(
        Filesystem $filesystem,
        File $file,
        ?Deploy $deploy = null,
        ?ComponentRegistrar $componentRegistrar = null
    ) {
        $this->mediaDirectory = $filesystem->getDirectoryRead(DirectoryList::MEDIA);
        $this->file = $file;
        // OM for backward compatibility
        $this->deploy = $deploy ?? ObjectManager::getInstance()->get(Deploy::class);
        $this->componentRegistrar = $componentRegistrar ?? ObjectManager::getInstance()->get(ComponentRegistrar::class);
    }

    /**
     * @return array
     */
    public function execute()
    {
        $result = [];

        if (!$this->mediaDirectory->isDirectory(Directory::DIRECTORY_CODES[Directory::IMPORT_FTP])) {
            $this->deploy->deployFolder(
                $this->componentRegistrar->getPath(
                    ComponentRegistrar::MODULE,
                    'Amasty_ProductAttachment'
                ) . DIRECTORY_SEPARATOR . 'pub'
            );
        }

        $folders = $this->mediaDirectory->read(Directory::DIRECTORY_CODES[Directory::IMPORT_FTP]);
        foreach ($folders as $file) {
            if ($this->mediaDirectory->isFile($file)) {
                $result[] = $this->file->getPathInfo($file)['basename'] ?? '';
            }
        }

        return $result;
    }
}
