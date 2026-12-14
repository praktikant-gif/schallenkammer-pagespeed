<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Setup\Patch\Data;

use Extendware\DeeplTranslator\Helper\Data as DeeplTranslator;
use Magento\Framework\App\Config\Storage\WriterInterface;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Setup\Patch\PatchRevertableInterface;

class AddAllowedLanguages implements DataPatchInterface, PatchRevertableInterface
{
    const DEEPL_ALLOWED_LANG_PATH = 'deepltranslator/general/allowed_languages';

    /**
     * @var WriterInterface
     */
    private $configWriter;

    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;

    /**
     * @var DeeplTranslator
     */
    private $deeplTranslator;

    /**
     * Constructor
     *
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param WriterInterface $configWriter
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        WriterInterface $configWriter,
        DeeplTranslator $deeplTranslator
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->configWriter = $configWriter;
        $this->deeplTranslator = $deeplTranslator;
    }

    /**
     * {@inheritdoc}
     */
    public function apply()
    {
        $path = self::DEEPL_ALLOWED_LANG_PATH;
        $value = implode(',', $this->deeplTranslator::DEEPL_LANGUAGES);
        $this->moduleDataSetup->getConnection()->startSetup();
        /** @var EavSetup $eavSetup */
        $this->configWriter->save($path, $value);
        $this->moduleDataSetup->getConnection()->endSetup();
    }

    public function revert()
    {
        $path = self::DEEPL_ALLOWED_LANG_PATH;
        $this->moduleDataSetup->getConnection()->startSetup();
        $this->configWriter->delete($path);
        $this->moduleDataSetup->getConnection()->endSetup();
    }

    /**
     * {@inheritdoc}
     */
    public function getAliases()
    {
        return [];
    }

    /**
     * {@inheritdoc}
     */
    public static function getDependencies()
    {
        return [
        ];
    }
}
