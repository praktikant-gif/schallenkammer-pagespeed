<?php
namespace Econsor\ProductImport\Console\Command;

use Magento\Framework\Exception\LocalizedException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Econsor\ProductImport\Model\CompareExportFiles;
// use Magento\Framework\Filesystem;
// use \Magento\Framework\Filesystem\Directory\WriteFactory;

class CompareExportFilesCommand extends Command
{
    private CompareExportFiles $compareExportFiles;
    private const NAME = 'name';

    public function __construct(
        CompareExportFiles $compareExportFiles,
        $name = null
    ) {
        $this->compareExportFiles = $compareExportFiles;
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('econsor:product-import:compare-export-files');
        $this->setDescription('Runs compare export files script');
        parent::configure();
    }

    /**
     * Execute the command
     *
     * @param InputInterface $input
     * @param OutputInterface $output
     *
     * @return int
     */
     protected function execute(InputInterface $input, OutputInterface $output): int
     {
        $exitCode = 0;

        // $output->writeln('<info>This is a test output</info>');
        // $output->writeln('<comment>This is a test output</comment>');
        $result = $this->compareExportFiles->compareCSV();
        $pathToFile = $this->compareExportFiles::PATH_A;

        if (empty($result)) {
            $output->writeln("<info>Die CSV-Dateien sind identisch</info>");
            return $exitCode;
        } else {
            $output->writeln("<info>Die folgenden SKUs sind nur in $pathToFile enthalten:</info>");
            foreach ($result as $row) {
                $output->writeln($row . "\n");
            }
            $exitCode = 1;
            return $exitCode;
        }
     }
}
