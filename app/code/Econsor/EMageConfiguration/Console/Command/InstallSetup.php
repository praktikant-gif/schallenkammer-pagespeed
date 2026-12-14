<?php

namespace Econsor\EMageConfiguration\Console\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class InstallSetup
 */
class InstallSetup extends Command
{
    /**
     * @var \Econsor\EMageConfiguration\Model\SetupData
     */
    protected $setupData;

    public function __construct(
        \Econsor\EMageConfiguration\Model\SetupData $setupData,
        $name = null
    ){
        parent::__construct($name);
        $this->setupData = $setupData;
    }

    /**
     * @inheritDoc
     */
    protected function configure()
    {
        $this->setName('e-mage:setup:install');
        $this->setDescription('Install E-Mage Configuration Setup.');

        parent::configure();
    }

    /**
     * Execute the command
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     *
     * @return null|int
     */
    public function execute(InputInterface $input, OutputInterface $output)
    {
        $this->setupData->processDataRows();
        $output->writeln('<info>* * * * * * * * * * * * *</info>');
        $output->writeln('<info> ___   __ __  __ ___ ___</info>');
        $output->writeln('<info>| -_|_|  |  |___| . | -_|</info>');
        $output->writeln('<info>|___| |     |___|__ |___|</info>');
        $output->writeln('<info>                |___|</info>');
        $output->writeln('<info>* * * * * * * * * * * * *</info>');
        $output->writeln('<info>Config has been successfully installed.</info>');
    }
}