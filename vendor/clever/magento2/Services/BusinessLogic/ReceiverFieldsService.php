<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Field\Contracts\FieldType;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Field\DTO\Field;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Field\FieldService;

/**
 * Class ReceiverFieldsService
 *
 * @package CleverReach\CleverReachIntegration\Services
 */
class ReceiverFieldsService extends FieldService
{
    /**
     * @return Field[]
     */
    public function getSupportedFields(): array
    {
        return array_merge(parent::getSupportedFields(), [
            new Field('shop', FieldType::TEXT),
            new Field('customernumber', FieldType::TEXT),
            new Field('lastorderdate', FieldType::DATE),
            new Field('ordercount', FieldType::NUMBER),
            new Field('totalspent', FieldType::NUMBER),
        ]);
    }

    /**
     * Retrieve list of fields that an integration supports.
     *
     * @return Field[]
     */
    public function getEnabledFields(): array
    {
        return $this->getSupportedFields();
    }
}
