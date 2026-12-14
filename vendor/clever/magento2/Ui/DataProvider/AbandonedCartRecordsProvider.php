<?php

namespace CleverReach\CleverReachIntegration\Ui\DataProvider;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Entities\CartAutomation;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Configuration\Configuration;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\Exceptions\RepositoryNotRegisteredException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ORM\RepositoryRegistry;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use CleverReach\CleverReachIntegration\Services\BusinessLogic\ConfigService;
use Magento\Framework\Api\Search\SearchResultInterface;
use Magento\Framework\Api\Search\SearchInterface;
use Magento\Framework\View\Element\UiComponent\DataProvider\DataProvider;

/**
 * Class AbandonedCartRecordsProvider
 *
 * @package CleverReach\CleverReachIntegration\Ui\DataProvider
 */
class AbandonedCartRecordsProvider extends DataProvider
{
    /**
     * @param SearchResultInterface $searchResult
     *
     * @return mixed[]
     *
     * @throws RepositoryNotRegisteredException
     */
    protected function searchResultToOutput(SearchResultInterface $searchResult): array
    {
        $arrItems = [];

        $arrItems['items'] = [];
        $cartAutomationMap = $this->getCartAutomationMap();

        foreach ($searchResult->getItems() as $item) {
            // @phpstan-ignore-next-line
            $payload = json_decode($item->getData('data'), true);
            $automationId = $payload['automationId'];
            $storeName = !empty($cartAutomationMap[$automationId]) ? $cartAutomationMap[$automationId] : '';
            $itemData = [
                // @phpstan-ignore-next-line
                'id' => $item->getData('id'),
                'scheduledTime' => $payload['scheduledTime'],
                'sentTime' => $payload['sentTime'],
                'cartId' => $payload['cartId'],
                'email' => $payload['email'],
                'isRecovered' => $payload['isRecovered'],
                'status' => $payload['status'],
                'errorMessage' => $payload['errorMessage'],
                // @phpstan-ignore-next-line
                'grand_total' => $item->getData('grand_total'),
                // @phpstan-ignore-next-line
                'quote_currency_code' => $item->getData('quote_currency_code'),
                'store_name' => $storeName,
            ];
            $arrItems['items'][] = $itemData;
        }

        $arrItems['totalRecords'] = $searchResult->getTotalCount();

        return $arrItems;
    }

    /**
     * @return mixed[]
     *
     * @throws RepositoryNotRegisteredException
     */
    private function getCartAutomationMap(): array
    {
        $cartAutomations = RepositoryRegistry::getRepository(CartAutomation::getClassName())->select();
        /** @var ConfigService $configService */
        $configService = ServiceRegister::getService(Configuration::CLASS_NAME);
        $map = [];
        /** @var CartAutomation $cartAutomation */
        foreach ($cartAutomations as $cartAutomation) {
            $name = str_replace(
                $configService->getIntegrationName() . ' - Abandoned Cart - ',
                '',
                $cartAutomation->getName()
            );
            $map[$cartAutomation->getId()] = $name;
        }

        return $map;
    }
}
