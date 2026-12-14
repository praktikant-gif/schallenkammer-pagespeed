<?php

namespace CleverReach\CleverReachIntegration\Ui\Component\Listing\Columns;

use Magento\Framework\Phrase;
use Magento\Ui\Component\Listing\Columns\Column;

class Status extends Column
{
    /**
     * @param mixed[] $dataSource
     *
     * @return mixed[]
     */
    public function prepareDataSource(array $dataSource): array
    {
        if (isset($dataSource['data']['items'])) {
            foreach ($dataSource['data']['items'] as &$item) {
                $name = $this->getData('name');
                if ($name === 'status') {
                    $item['recoveryEmailStatus'] = $item['status'];
                    $item[$name] = $this->getStatusLabel($item['status']);
                }

                if ($name === 'isRecovered') {
                    $item['recoveryStatus'] = $item['isRecovered'];
                    $item[$name] = $this->getRecoveryStatusEmail($item['isRecovered']);
                }

            }
        }

        return $dataSource;
    }

    /**
     * @param mixed $status
     *
     * @return Phrase
     */
    private function getStatusLabel($status): Phrase
    {
        switch ($status) {
            case 'sent':
                return __('Sent');
            case 'sending':
                return __('Sending');
            case 'pending':
                return __('Pending');
            default:
                return __('Not sent');
        }
    }

    /**
     * @param mixed $status
     *
     * @return Phrase
     */
    private function getRecoveryStatusEmail($status): Phrase
    {
        return $status ? __('Recovered') : __('Not recovered');
    }
}
