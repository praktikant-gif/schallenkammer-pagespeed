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
namespace Extendware\DeeplTranslator\Console\Command;

use Extendware\DeeplTranslator\Helper\Data as translateHelper;
use Extendware\DeeplTranslator\Helper\MessageQueue;
use Magento\Framework\App\State;
use Symfony\Component\Console\Command\Command;

class TranslateGeneral extends Command
{
    public const GENERAL_RANGE = 'range';

    public const GENERAL_DESTINATION_LANGUAGE = 'store';

    public const GENERAL_MESSAGEQUEUE_ADMIN = 'mqadmin';

    public const GENERAL_FROM_STORE = 'source';

    /**
     * @var MessageQueue
     */
    protected $_messageQueue;

    /**
     * @var translateHelper
     */
    protected $_translateHelper;

    /**
     * @var State
     */
    protected $_state;

    protected $data;
    /**
     * @param translateProduct $translateProduct
     * @param translateHelper $translateHelper
     * @param mixed $queueAttribute
     */
    public function __construct(
        translateHelper $translateHelper,
        MessageQueue $messageQueue,
        State $state,
        array $data = []
    ) {
        $this->_translateHelper = $translateHelper;
        $this->_messageQueue = $messageQueue;
        $this->_state = $state;
        $this->data = $data;
        parent::__construct();
    }

    public function commandProcess($input, $output)
    {
        $this->_state->setAreaCode(\Magento\Framework\App\Area::AREA_ADMINHTML);
        $time = microtime(true);
        $blockRange = $input->getOption(self::GENERAL_RANGE);
        $destinationLanguage = $input->getOption(self::GENERAL_DESTINATION_LANGUAGE);
        $messageQueueAdmin = $input->getOption(self::GENERAL_MESSAGEQUEUE_ADMIN);
        $fromStore = $input->getOption(self::GENERAL_FROM_STORE);
        $blockIds = $this->_translateHelper->verifyRange($blockRange);
        $queueAttribute = $this->data['queueAttribute'];
        $processKey = $this->data['processKey'];

        if (!$blockIds) {
            $output->writeln('<error>' . $processKey . ' range is not proper. Please provide range like 10-20</error>');

            return \Magento\Framework\Console\Cli::RETURN_FAILURE;
        }

        if ($messageQueueAdmin) {
            $adminUserId = $this->_translateHelper->getUserIdFromAdmin($messageQueueAdmin);
            //message queue start
            if (!$adminUserId) {
                $output->writeln('<error>Please provide proper username</error>');

                return \Magento\Framework\Console\Cli::RETURN_FAILURE;
            }

            try {
                if ($fromStore) {
                    $this->_messageQueue->publish($destinationLanguage, $blockIds, $queueAttribute, $processKey, $adminUserId, $fromStore);
                } else {
                    $this->_messageQueue->publish($destinationLanguage, $blockIds, $queueAttribute, $processKey, $adminUserId);
                }

                $output->writeln('<info>Message is added to queue</info>');

                return \Magento\Framework\Console\Cli::RETURN_SUCCESS;
            } catch (LocalizedException $e) {
                $output->writeln('<error>' . $e->getMessage() . '</error>');

                return \Magento\Framework\Console\Cli::RETURN_FAILURE;
            } catch (\Exception $e) {
                $output->writeln('<error>Something went wrong while translating ' . $processKey . '</error>');

                return \Magento\Framework\Console\Cli::RETURN_FAILURE;
            }
            //message queue end
        } else {
            //without message queue start
            foreach ($blockIds as $blockId) {
                try {
                    $translateModel = $this->data['translateModel'];
                    $translateMethod = $this->data['translateMethod'];

                    if ($fromStore) {
                        $translateModel->{$translateMethod}($blockId, $destinationLanguage, $fromStore);
                    } else {
                        $translateModel->{$translateMethod}($blockId, $destinationLanguage);
                    }

                    $output->writeln('<info>Translation completed for `' . $blockId . ' - ' . $destinationLanguage . '`</info>');
                } catch (\Exception $e) {
                    $output->writeln('<error>' . $blockId . ' - ' . $e->getMessage() . '</error>');
                }
            }
            $output->writeln('<info>Execution time: ' . (microtime(true) - $time) . '</info>');
            $output->writeln('<info>All Translation has been completed`</info>');

            return \Magento\Framework\Console\Cli::RETURN_SUCCESS;
            //without message queue end
        }
    }
}
