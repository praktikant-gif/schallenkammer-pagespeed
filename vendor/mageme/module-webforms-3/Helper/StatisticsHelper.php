<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Helper;

use MageMe\WebForms\Api\Data\MessageInterface;
use MageMe\WebForms\Api\Data\ResultInterface;
use MageMe\WebForms\Api\Data\StatisticsInterface;
use MageMe\WebForms\Api\StatisticsRepositoryInterface;
use MageMe\WebForms\Config\Options\Result\ApprovalStatus;
use MageMe\WebForms\Config\Path;
use MageMe\WebForms\Helper\Statistics\FormStat;
use MageMe\WebForms\Helper\Statistics\ResultStat;
use Magento\Config\Model\ResourceModel\Config;
use Magento\Config\Model\ResourceModel\Config\Data\CollectionFactory as ConfigCollectionFactory;
use Magento\Framework\Exception\CouldNotDeleteException;
use Magento\Framework\Model\AbstractModel;
use Magento\Framework\Stdlib\DateTime\DateTime;

class StatisticsHelper
{
    const PATH_UPDATED = Path::SECTION_STATISTICS . '/updated';
    const IS_UNREAD_REPLY = 'is_unread_reply';
    const STATISTICS = 'statistics';
    /**
     * @var array
     */
    private $enabledStats;
    /**
     * @var Config
     */
    private $config;
    /**
     * @var FormStat
     */
    private $formStat;
    /**
     * @var ResultStat
     */
    private $resultStat;
    /**
     * @var StatisticsRepositoryInterface
     */
    private $statisticsRepository;
    /**
     * @var DateTime
     */
    private $dateTime;
    /**
     * @var ConfigCollectionFactory
     */
    private $configCollectionFactory;
    /**
     * @var ConfigHelper
     */
    private $configHelper;

    /**
     * @param ConfigHelper $configHelper
     * @param StatisticsRepositoryInterface $statisticsRepository
     * @param ResultStat $resultStat
     * @param FormStat $formStat
     * @param Config $config
     * @param DateTime $dateTime
     * @param ConfigCollectionFactory $configCollectionFactory
     */
    public function __construct(
        ConfigHelper                  $configHelper,
        StatisticsRepositoryInterface $statisticsRepository,
        ResultStat                    $resultStat,
        FormStat                      $formStat,
        Config                        $config,
        DateTime                      $dateTime,
        ConfigCollectionFactory       $configCollectionFactory

    ) {
        $this->config                  = $config;
        $this->formStat                = $formStat;
        $this->resultStat              = $resultStat;
        $this->statisticsRepository    = $statisticsRepository;
        $this->dateTime                = $dateTime;
        $this->configCollectionFactory = $configCollectionFactory;
        $this->configHelper            = $configHelper;
    }

    /**
     * @return bool
     */
    public function isEnabled(): bool
    {
        return $this->configHelper->getStatisticsEnable();
    }

    /**
     * @return bool
     */
    public function isCronEnabled(): bool
    {
        return $this->configHelper->getStatisticsCronEnable();
    }

    /**
     * @return bool
     */
    public function isShowNullStats(): bool
    {
        return $this->configHelper->getStatisticsShowNullStats();
    }

    /**
     * @return FormStat
     */
    public function getFormStatistics(): FormStat
    {
        return $this->formStat;
    }

    /**
     * @return ResultStat
     */
    public function getResultStatistics(): ResultStat
    {
        return $this->resultStat;
    }

    /**
     * @param string $code
     * @return bool
     */
    public function getStatEnabled(string $code): bool
    {
        if (!$this->enabledStats) {
            $this->enabledStats = $this->configHelper->getStatisticsEnabledStats();
        }
        return in_array($code, $this->enabledStats);
    }

    /**
     * @return void
     */
    public function calculateFormStatistics(): void
    {
        if ($this->getStatEnabled(FormStat::RESULT_ALL)) {
            $this->formStat->calculateFormAllResultCount();
        }
        if ($this->getStatEnabled(FormStat::RESULT_UNREAD)) {
            $this->formStat->calculateFormUnreadResultCount();
        }
        if ($this->getStatEnabled(FormStat::RESULT_REPLIED)) {
            $this->formStat->calculateFormRepliedResultCount();
        }
        if ($this->getStatEnabled(FormStat::RESULT_FOLLOW_UP)) {
            $this->resultStat->calculateResultUnreadMessagesCount();
            $this->formStat->calculateFormUnreadMessagesCount();
            $this->formStat->calculateFormFollowUpCount();
        }
        if ($this->getStatEnabled(FormStat::RESULT_STATUS_NOT_APPROVED)) {
            $this->formStat->calculateFormResultStatusCount(ApprovalStatus::STATUS_NOT_APPROVED);
        }
        if ($this->getStatEnabled(FormStat::RESULT_STATUS_PENDING)) {
            $this->formStat->calculateFormResultStatusCount(ApprovalStatus::STATUS_PENDING);
        }
        if ($this->getStatEnabled(FormStat::RESULT_STATUS_APPROVED)) {
            $this->formStat->calculateFormResultStatusCount(ApprovalStatus::STATUS_APPROVED);
        }
        if ($this->getStatEnabled(FormStat::RESULT_STATUS_COMPLETED)) {
            $this->formStat->calculateFormResultStatusCount(ApprovalStatus::STATUS_COMPLETED);
        }

        // record the update time
        $this->saveUpdatedDate();
    }

    /**
     * @param string $entityType
     * @param string $entityKey
     * @return string
     */
    public function getJsonStatSql(string $entityType, string $entityKey): string
    {
        return $this->formStat->getJsonStatSql($entityType, $entityKey);
    }

    /**
     * @return bool
     */
    public function showBadge(): bool
    {
        return $this->configHelper->getStatisticsShowUnreadBadge()
            && $this->getStatEnabled(FormStat::RESULT_UNREAD);
    }

    /**
     * @param ResultInterface|AbstractModel $result
     * @return void
     */
    public function processResultAfterSave($result): void
    {
        if ($this->getStatEnabled(FormStat::RESULT_UNREAD)) {
            if ((bool)$result->getOrigData(ResultInterface::IS_READ) != (bool)$result->getIsRead()) {
                if ($result->getIsRead()) {
                    $this->formStat->decStatValue($result->getFormId(), FormStat::RESULT_UNREAD);
                } else {
                    $this->formStat->incStatValue($result->getFormId(), FormStat::RESULT_UNREAD);
                }
            }
        }
        if ($this->getStatEnabled(FormStat::RESULT_REPLIED)) {
            if ((bool)$result->getOrigData(ResultInterface::IS_REPLIED) != (bool)$result->getIsReplied()) {
                if ($result->getIsReplied()) {
                    $this->formStat->incStatValue($result->getFormId(), FormStat::RESULT_REPLIED);
                } else {
                    $this->formStat->decStatValue($result->getFormId(), FormStat::RESULT_REPLIED);
                }
            }
        }
        if ((int)$result->getOrigData(ResultInterface::APPROVED) != (int)$result->getApproved()) {
            $statusCode = $this->formStat->getStatusCode($result->getApproved());
            if ($this->getStatEnabled($statusCode)) {
                $this->formStat->incStatValue($result->getFormId(), $statusCode);
            }
            $oldStatusCode = (int)$result->getOrigData(ResultInterface::APPROVED);
            if ($this->getStatEnabled($oldStatusCode)) {
                $this->formStat->decStatValue($result->getFormId(), $oldStatusCode);
            }
        }
    }

    /**
     * @param ResultInterface|AbstractModel $result
     * @return void
     */
    public function processNewResultAfterSave($result): void
    {
        if ($this->getStatEnabled(FormStat::RESULT_ALL)) {
            $this->formStat->incStatValue($result->getFormId(), FormStat::RESULT_ALL);
        }
        if ($this->getStatEnabled(FormStat::RESULT_UNREAD) && !$result->getIsRead()) {
            $this->formStat->incStatValue($result->getFormId(), FormStat::RESULT_UNREAD);
        }
        if ($this->getStatEnabled(FormStat::RESULT_REPLIED) && $result->getIsReplied()) {
            $this->formStat->incStatValue($result->getFormId(), FormStat::RESULT_REPLIED);
        }
        $statusCode = $this->formStat->getStatusCode($result->getApproved());
        if ($this->getStatEnabled($statusCode)) {
            $this->formStat->incStatValue($result->getFormId(), $statusCode);
        }
    }

    /**
     * @param ResultInterface|AbstractModel $result
     * @return void
     */
    public function processResultAfterDelete($result): void
    {
        if ($this->getStatEnabled(FormStat::RESULT_ALL)) {
            $this->formStat->decStatValue($result->getFormId(), FormStat::RESULT_ALL);
        }
        if ($this->getStatEnabled(FormStat::RESULT_UNREAD) && !$result->getIsRead()) {
            $this->formStat->decStatValue($result->getFormId(), FormStat::RESULT_UNREAD);
        }
        if ($this->getStatEnabled(FormStat::RESULT_REPLIED) && $result->getIsReplied()) {
            $this->formStat->decStatValue($result->getFormId(), FormStat::RESULT_REPLIED);
        }
        $statusCode = $this->formStat->getStatusCode($result->getApproved());
        if ($this->getStatEnabled($statusCode)) {
            $this->formStat->decStatValue($result->getFormId(), $statusCode);
        }

        /** @var StatisticsInterface $stat */
        foreach ($this->statisticsRepository->getListByEntity(ResultStat::ENTITY_TYPE,
            $result->getId())->getItems() as $stat) {
            if ($stat->getCode() == ResultStat::CUSTOMER_MESSAGE_UNREAD && $this->getStatEnabled(FormStat::RESULT_FOLLOW_UP)) {
                $msgCount = (int)$stat->getValue();
                if ($msgCount > 0) {
                    $this->formStat->decStatValue($result->getFormId(), FormStat::RESULT_MESSAGE_UNREAD, $msgCount);
                    $this->formStat->decStatValue($result->getFormId(), FormStat::RESULT_FOLLOW_UP);
                }
            }
            try {
                $this->statisticsRepository->delete($stat);
            } catch (CouldNotDeleteException $e) {
                continue;
            }
        }
    }

    /**
     * @param MessageInterface|AbstractModel $message
     * @return void
     */
    public function processMessageAfterSave($message): void
    {
        if ($this->getStatEnabled(FormStat::RESULT_FOLLOW_UP) && $message->getIsFromCustomer()) {
            if ((bool)$message->getOrigData(ResultInterface::IS_READ) != (bool)$message->getIsRead()) {
                if ($message->getIsRead()) {
                    $this->resultStat->decStatValue($message->getResultId(), ResultStat::CUSTOMER_MESSAGE_UNREAD);
                    $this->formStat->decStatValue($message->getResult()->getFormId(), FormStat::RESULT_MESSAGE_UNREAD);
                } else {
                    $this->resultStat->incStatValue($message->getResultId(), ResultStat::CUSTOMER_MESSAGE_UNREAD);
                    $this->formStat->incStatValue($message->getResult()->getFormId(), FormStat::RESULT_MESSAGE_UNREAD);
                }
                $this->formStat->calculateFormFollowUpCount($message->getResult()->getFormId());
            }
        }
    }

    /**
     * @param MessageInterface|AbstractModel $message
     * @return void
     */
    public function processNewMessageAfterSave($message): void
    {
        if ($this->getStatEnabled(FormStat::RESULT_FOLLOW_UP)) {
            if ($message->getIsFromCustomer() && !$message->getIsRead()) {
                $this->resultStat->incStatValue($message->getResultId(), ResultStat::CUSTOMER_MESSAGE_UNREAD);
                $this->formStat->incStatValue($message->getResult()->getFormId(), FormStat::RESULT_MESSAGE_UNREAD);
                $this->formStat->calculateFormFollowUpCount($message->getResult()->getFormId());
            }
        }
    }

    /**
     * @param MessageInterface|AbstractModel $message
     * @return void
     */
    public function processMessageAfterDelete($message): void
    {
        if ($this->getStatEnabled(FormStat::RESULT_FOLLOW_UP)) {
            if ($message->getIsFromCustomer() && !$message->getIsRead()) {
                $this->resultStat->decStatValue($message->getResultId(), ResultStat::CUSTOMER_MESSAGE_UNREAD);
                $this->formStat->decStatValue($message->getResult()->getFormId(), FormStat::RESULT_MESSAGE_UNREAD);
                $this->formStat->calculateFormFollowUpCount($message->getResult()->getFormId());
            }
        }
    }

    /**
     * @return string
     */
    public function getUpdatedDate(): string
    {
        return $this->getConfigValue(self::PATH_UPDATED);
    }

    /**
     * @param string $path
     * @return string
     */
    private function getConfigValue(string $path): string
    {
        $collection = $this->configCollectionFactory->create();
        $collection->addFieldToFilter('path', ['eq' => $path]);
        return $collection->count() ? $collection->getFirstItem()->getData()['value'] : '';
    }

    /**
     * @return $this
     */
    public function saveUpdatedDate(): self
    {
        $this->config->saveConfig(self::PATH_UPDATED, $this->dateTime->gmtDate());
        return $this;
    }
}
