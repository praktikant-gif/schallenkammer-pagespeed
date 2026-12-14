<?php

namespace Econsor\ProductImport\Console\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Econsor\ProductImport\Model\FixImages;
use Magento\Framework\App\State;

class FixImagesCommand extends Command
{
    protected $fixImages;
    protected $state;

    public function __construct(
        FixImages $fixImages,
        State $state,
        $name = null
    )
    {
        $this->fixImages = $fixImages;
        $this->state = $state;
        parent::__construct($name);
    }

    /**
     * Initialization of the command.
     */
    protected function configure()
    {
        $this->setName('econsor:product-import:fix-images');
        $this->setDescription('Runs fix image script');
        parent::configure();
    }

    /**
     * CLI command description.
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     *
     * @return void
     */
    protected function execute(InputInterface $input, OutputInterface $output): void
    {
        $this->state->setAreaCode(\Magento\Framework\App\Area::AREA_FRONTEND);
        $this->fixImages->execute();
    }
}
