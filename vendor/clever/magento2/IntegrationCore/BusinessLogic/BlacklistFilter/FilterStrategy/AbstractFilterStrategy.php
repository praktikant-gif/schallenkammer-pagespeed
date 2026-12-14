<?php

namespace CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\FilterStrategy;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\BlacklistFilter\Contracts\FilterStrategy;

abstract class AbstractFilterStrategy implements FilterStrategy
{
    /**
     * @var string
     */
    protected $rule;

    /**
     * @param string $rule
     */
    public function __construct($rule)
    {
        $this->rule = $rule;
    }
}
