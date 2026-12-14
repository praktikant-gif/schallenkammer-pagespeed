<?php

namespace CleverReach\CleverReachIntegration\User;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Contracts\AuthorizationService;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;

/**
 * Class OfflineModeTickHandler
 *
 * @package CleverReach\CleverReachIntegration\User
 */
class OfflineModeTickHandler
{
    // 12 hours in seconds.
    public const MIN_TIME_BETWEEN_CHECKS = 43200;

    /**
     * Recovers user from offline mode.
     *
     * @throws QueryFilterInvalidParamException
     */
    public static function handle(): void
    {
        $lastCheck = static::getConfigService()->getOfflineModeCheckTime();
        if (static::getAuthService()->isOffline() && ((time() - self::MIN_TIME_BETWEEN_CHECKS) > $lastCheck)) {
            static::getAuthService()->getFreshOfflineStatus();
            static::getConfigService()->setOfflineModeCheckTime(time());
        }
    }

    /**
     * Provides authorization service.
     *
     * @return AuthorizationService
     */
    protected static function getAuthService(): AuthorizationService
    {
        /** @var AuthorizationService $authorizationService */
        $authorizationService = ServiceRegister::getService(AuthorizationService::CLASS_NAME);

        return $authorizationService;
    }

    /**
     * @return ConfigService
     */
    protected static function getConfigService(): ConfigService
    {
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);

        return $configService;
    }
}
