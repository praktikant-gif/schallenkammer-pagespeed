<?php

namespace Econsor\ProductImport\Console\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Econsor\ProductImport\Model\FixSwatchesFactory;
use Magento\Framework\App\State;

class FixSwatchesCommand extends Command
{
    protected $fixSwatches;
    protected $state;

    public function __construct(
        FixSwatchesFactory $fixSwatches,
        State $state,
                         $name = null
    )
    {
        $this->fixSwatches = $fixSwatches;
        $this->state = $state;
        parent::__construct('econsor:product-import:fix-swatches');
    }

    /**
     * Initialization of the command.
     */
    protected function configure()
    {
        $this->setName('econsor:product-import:fix-swatches');
        $this->setDescription('Runs fix swatches script');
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
        $this->fixSwatches->create()->execute();
    }
}
