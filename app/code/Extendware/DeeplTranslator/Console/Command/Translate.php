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
use Extendware\DeeplTranslator\Model\Translator\Product as ProductTranslator;
use Magento\Framework\App\State;
use Magento\Framework\ObjectManagerInterface;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class Translate extends TranslateGeneral
{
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

    /**
     * @var Array
     */
    protected $data;

    /**
     * @var ObjectManagerInterface
     */
    private $_objectManager;

    /**
     * @param translateHelper $translateHelper
     * @param MessageQueue $messageQueue
     * @param State $state
     * @param ObjectManagerInterface $objectmanager
     * @param array $data
     */
    public function __construct(
        translateHelper $translateHelper,
        MessageQueue $messageQueue,
        State $state,
        ObjectManagerInterface $objectmanager,
        array $data = []
    ) {
        $this->_translateHelper = $translateHelper;
        $this->_messageQueue = $messageQueue;
        $this->_state = $state;
        $this->data = $data;
        $this->_objectManager = $objectmanager;
        parent::__construct($translateHelper, $messageQueue, $state, $data);
    }

    /**
     * @param InputInterface $input
     * @param OutputInterface $output
     *
     * @return int
     */
    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ) {
        $this->data['translateModel'] = $this->_objectManager->get(ProductTranslator::class);
        $this->commandProcess($input, $output);

        return \Magento\Framework\Console\Cli::RETURN_SUCCESS;
    }

    /**
     * @return void
     */
    protected function configure()
    {
        $this->setName('extendware_deepltranslator:translate');
        $this->setDescription('Translate Via DeepL');
        $this->setDefinition([
            new InputOption(parent::GENERAL_RANGE, '-r', InputOption::VALUE_REQUIRED, 'product range translate'),
            new InputOption(parent::GENERAL_DESTINATION_LANGUAGE, '-s', InputOption::VALUE_REQUIRED, 'Destination language'),
            new InputOption(parent::GENERAL_FROM_STORE, '-f', InputOption::VALUE_OPTIONAL, 'From Store'),
            new InputOption(parent::GENERAL_MESSAGEQUEUE_ADMIN, '-m', InputOption::VALUE_REQUIRED, 'Message queue admin username'),
        ]);
        parent::configure();
    }
}
