<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @attribute    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Console\Command;

use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class TranslateAttribute extends TranslateGeneral
{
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
        $this->commandProcess($input, $output);

        return 0;
    }

    /**
     * @return void
     */
    protected function configure()
    {
        $this->setName('extendware_deepltranslator:translateattribute');
        $this->setDescription('Translate Via DeepL');
        $this->setDefinition([
            new InputOption(parent::GENERAL_RANGE, '-r', InputOption::VALUE_REQUIRED, 'attribute range translate'),
            new InputOption(parent::GENERAL_DESTINATION_LANGUAGE, '-s', InputOption::VALUE_REQUIRED, 'Destination language'),
            new InputOption(parent::GENERAL_FROM_STORE, '-f', InputOption::VALUE_OPTIONAL, 'From Store'),
            new InputOption(parent::GENERAL_MESSAGEQUEUE_ADMIN, '-m', InputOption::VALUE_REQUIRED, 'Message queue admin username'),
        ]);
        parent::configure();
    }
}
