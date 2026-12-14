<?php

namespace CleverReach\CleverReachIntegration\Services\Infrastructure;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Interfaces\ShopLoggerAdapter;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\LogData;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Singleton;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use Magento\Framework\App\ObjectManager;
use Psr\Log\LoggerInterface;

use function call_user_func;

/**
 * Class LoggerService
 *
 * @package CleverReach\CleverReachIntegration\Services\Infrastructure
 */
class LoggerService extends Singleton implements ShopLoggerAdapter
{
    /**
     * Singleton instance of this class.
     *
     * @var static
     */
    protected static $instance;
    /**
     * Log level names for corresponding log level codes.
     *
     * @var array<int , string>
     */
    private static $logLevelName = [
        Logger::ERROR => 'error',
        Logger::WARNING => 'warning',
        Logger::INFO => 'info',
        Logger::DEBUG => 'debug',
    ];

    /**
     * Magento logger interface.
     *
     * @var LoggerInterface
     */
    private $logger;

    /**
     * Logger service constructor.
     *
     */
    protected function __construct()
    {
        parent::__construct();

        $objectManager = ObjectManager::getInstance();
        $this->logger = $objectManager->create(LoggerInterface::class);

        static::$instance = $this;
    }

    /**
     * Logs message in the system.
     *
     * @param LogData $data
     */
    public function logMessage(LogData $data): void
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
        $minLogLevel = $configService->getMinLogLevel();
        $logLevel = $data->getLogLevel();

        if (($logLevel > $minLogLevel) && !$configService->isDebugModeEnabled()) {
            return;
        }

        $message = 'CLEVERREACH LOG:
            Date: ' . date('d/m/Y') . '
            Time: ' . date('H:i:s') . '
            Log level: ' . self::$logLevelName[$logLevel] . '
            Message: ' . $data->getMessage();
        $context = $data->getContext();
        if (!empty($context)) {
            $message .= '
            Context data: [';
            foreach ($context as $item) {
                $message .= '"' . $item->getName() . '" => "' . json_encode(
                    $item->getValue(),
                    JSON_PRETTY_PRINT
                ) . '", ';
            }

            $message .= ']';
        }

        /** @var callable $callback */
        $callback = [$this->logger, self::$logLevelName[$logLevel]];
        call_user_func($callback, $message);
    }
}
