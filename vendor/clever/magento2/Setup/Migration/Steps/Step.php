<?php

namespace CleverReach\CleverReachIntegration\Setup\Migration\Steps;

use CleverReach\CleverReachIntegration\Setup\DatabaseHandler;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\APICredentialsNotPresentException;
use CleverReach\CleverReachIntegration\Setup\Migration\Exceptions\FailedToExecuteMigrationStepException;

/**
 * Class Step
 *
 * @package CleverReach\CleverReachIntegration\Setup\Steps
 */
abstract class Step
{
    /**
     * Executes migration step.
     *
     * @param DatabaseHandler $db
     *
     * @throws FailedToExecuteMigrationStepException
     * @throws APICredentialsNotPresentException
     */
    abstract public function execute(DatabaseHandler $db): void;
}
