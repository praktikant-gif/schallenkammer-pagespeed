<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\ConfigurationManager;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\QueryFilterInvalidParamException;
use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\FailedToExecuteMigrationStepException;

/**
 * Class MigrateDynamicContentData
 *
 * @package CleverReach\CleverReachIntegration\Setup\Migration\Steps
 */
class MigrateDynamicContentData extends Step
{
    /**
     * Migrate dynamic content data.
     *
     * @param DatabaseHandler $db
     *
     * @throws FailedToExecuteMigrationStepException
     */
    public function execute(DatabaseHandler $db): void
    {
        $productSearchId = $db->getConfigValue('CLEVERREACH_PRODUCT_SEARCH_CONTENT_ID');
        $productSearchPassword = $db->getConfigValue('CLEVERREACH_PRODUCT_SEARCH_PASSWORD');

        if ($productSearchId && $productSearchPassword) {
            try {
                ConfigurationManager::getInstance()->saveConfigValue(
                    'dynamicContentPassword',
                    $productSearchPassword
                );

                ConfigurationManager::getInstance()->saveConfigValue(
                    'dynamicContentIds',
                    json_encode([$productSearchId])
                );
            } catch (QueryFilterInvalidParamException $e) {
                throw new FailedToExecuteMigrationStepException(
                    'Failed to execute MigrateDynamicContentData step because: ' . $e->getMessage()
                );
            }
        }
    }
}
