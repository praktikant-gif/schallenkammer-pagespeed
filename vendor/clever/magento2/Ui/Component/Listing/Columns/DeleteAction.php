<?php

namespace CleverReach\CleverReachIntegration\Ui\Component\Listing\Columns;

use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Multistore\AbandonedCart\Contracts\RecoveryEmailStatus;
use Magento\Framework\View\Element\UiComponent\ContextInterface;
use Magento\Framework\View\Element\UiComponentFactory;
use Magento\Ui\Component\Listing\Columns\Column;
use Magento\Framework\UrlInterface;

class DeleteAction extends Column
{
    /** Url path */
    public const URL_PATH_TRIGGER = 'cleverreach/abandonedcart/trigger';
    public const URL_PATH_DELETE = 'cleverreach/abandonedcart/removerecord';

    /** @var UrlInterface */
    protected $urlBuilder;

    /**
     * @param ContextInterface $context
     * @param UiComponentFactory $uiComponentFactory
     * @param UrlInterface $urlBuilder
     * @param mixed[] $components
     * @param mixed[] $data
     */
    public function __construct(
        ContextInterface $context,
        UiComponentFactory $uiComponentFactory,
        UrlInterface $urlBuilder,
        array $components = [],
        array $data = []
    ) {
        $this->urlBuilder = $urlBuilder;
        parent::__construct($context, $uiComponentFactory, $components, $data);
    }

    /**
     * Prepare Data Source
     *
     * @param mixed[] $dataSource
     *
     * @return mixed[]
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                $name = $this->getData('name');
                $status = $item['recoveryEmailStatus'];
                if (in_array($status, [RecoveryEmailStatus::PENDING, RecoveryEmailStatus::NOT_SENT], true)) {
                    $item[$name]['trigger'] = [
                        'href' => $this->urlBuilder->getUrl(self::URL_PATH_TRIGGER, ['recordId' => $item['id']]),
                        'label' => __('Send recovery email now')
                    ];
                }

                if ($status !== 'sending') {
                    $item[$name]['delete'] = [
                        'href' => $this->urlBuilder->getUrl(self::URL_PATH_DELETE, ['recordId' => $item['id']]),
                        'label' => __('Delete'),
                        'confirm' => [
                            'title' => __('Delete abandoned cart record'),
                            'message' => __('Are you sure you wan\'t to delete a record?')
                        ]
                    ];
                }
            }
        }

        return $dataSource;
    }
}
