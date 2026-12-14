<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Setup;

use MageMe\WebForms\Api\Data\FieldsetInterface;
use MageMe\WebForms\Api\Data\FormInterface;
use MageMe\WebForms\Api\Data\MessageInterface;
use MageMe\WebForms\Api\Data\ResultInterface;
use MageMe\WebForms\Config\Path;
use MageMe\WebForms\Setup\Table\FieldsetTable;
use MageMe\WebForms\Setup\Table\FormTable;
use MageMe\WebForms\Setup\Table\MessageTable;
use MageMe\WebForms\Setup\Table\ResultTable;
use MageMe\WebForms\Setup\Table\StatisticsTable;
use Magento\Framework\DB\Ddl\Table;
use Magento\Framework\Setup\ModuleContextInterface;
use Magento\Framework\Setup\SchemaSetupInterface;
use Magento\Framework\Setup\UpgradeSchemaInterface;

class UpgradeSchema implements UpgradeSchemaInterface
{

    /**
     * @inheritdoc
     */
    public function upgrade(SchemaSetupInterface $setup, ModuleContextInterface $context)
    {
        $setup->startSetup();
        $configTable   = $setup->getTable('core_config_data');

        if (version_compare($context->getVersion(), '3.1.0', '<')) {
            $oldPaths   = [
                'webforms/captcha/public_key',
                'webforms/captcha/private_key',
                'webforms/captcha/public_key3',
                'webforms/captcha/private_key3',
                'webforms/captcha/recaptcha_version',
                'webforms/captcha/position',
                'webforms/captcha/theme',
                'webforms/captcha/score_threshold',
                'webforms/captcha/validation_failure_message',
                'webforms/captcha/technical_failure_message',
            ];
            $connection = $setup->getConnection();
            foreach ($oldPaths as $oldPath) {
                $newPath = str_replace('webforms/captcha', Path::CAPTCHA_SECTION_RECAPTCHA, $oldPath);
                $select  = $connection->select()->from(
                    $configTable
                )->where(
                    'path = ?',
                    $oldPath
                );
                $rows    = $connection->fetchAll($select);
                foreach ($rows as $oldData) {
                    $connection->insertOnDuplicate($configTable, [
                        'scope'    => $oldData['scope'],
                        'scope_id' => $oldData['scope_id'],
                        'path'     => $newPath,
                        'value'    => $oldData['value']
                    ]);
                }
            }
        }

        $setup->endSetup();
    }
}
