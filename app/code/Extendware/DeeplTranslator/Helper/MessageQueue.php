<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @category    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Helper;

use Magento\AsynchronousOperations\Api\Data\OperationInterface;
use Magento\AsynchronousOperations\Api\Data\OperationInterfaceFactory;
use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Helper\AbstractHelper;
use Magento\Framework\App\Helper\Context;
use Magento\Framework\Bulk\BulkManagementInterface;
use Magento\Framework\DataObject\IdentityGeneratorInterface;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\Exception\NoSuchEntityException;


class MessageQueue extends AbstractHelper
{
    /**
     * @var UserContextInterface
     */
    protected $_userContext;

    /**
     * @var IdentityGeneratorInterface
     */
    protected $_identityService;

    /**
     * @var int
     */
    protected $_bulkSize;

    /**
     * @var BulkManagementInterface
     */
    protected $_bulkManagement;

    /**
     * @var SerializerInterface
     */
    protected $_serializer;

    /**
     * @var OperationInterfaceFactory
     */
    protected $_operationFactory;

    /**
     * @param Context $context
     * @param IdentityGeneratorInterface $identityService
     * @param BulkManagementInterface $bulkManagement
     * @param SerializerInterface $serializer
     * @param OperationInterfaceFactory $operationFactory
     * @param UserContextInterface $userContext
     * @param int $bulkSize
     */
    public function __construct(
        Context $context,
        IdentityGeneratorInterface $identityService,
        BulkManagementInterface $bulkManagement,
        SerializerInterface $serializer,
        OperationInterfaceFactory $operationFactory,
        UserContextInterface $userContext,
        int $bulkSize = 20
    ) {
        $this->_identityService = $identityService;
        $this->_bulkManagement = $bulkManagement;
        $this->_bulkSize = $bulkSize;
        $this->_serializer = $serializer;
        $this->_operationFactory = $operationFactory;
        $this->_userContext = $userContext;
        parent::__construct($context);
    }

    /**
     * @param $storeId
     * @param $blockIds
     * @param $messageQueueAdmin
     * @param mixed $processIds
     * @param mixed $queueAttribute
     * @param mixed $processKey
     * @param $source
     *
     * @return void
     */
    public function publish(
        $storeId,
        $processIds,
        $queueAttribute,
        $processKey,
        $messageQueueAdmin = null,
        $source = false
    ): void {
        if (!$messageQueueAdmin) {
            $messageQueueAdmin = $this->_userContext->getUserId();
        }

        $processIdsChunks = array_chunk($processIds, $this->_bulkSize);
        $bulkUuid = $this->_identityService->generateId();
        $bulkDescription = __('Translate ' . $processKey . ' for ' . count($processIds) . ' selected ' . $processKey);
        $operations = [];

        foreach ($processIdsChunks as $processIdsChunk) {
            $operations[] = $this->makeOperation(
                'Translate ' . $processKey . ' from admin',
                $queueAttribute,
                $storeId,
                $processIdsChunk,
                $bulkUuid,
                $processKey,
                $source
            );
        }

        if (!empty($operations)) {
            $result = $this->_bulkManagement->scheduleBulk(
                $bulkUuid,
                $operations,
                $bulkDescription,
                $messageQueueAdmin
            );
        }
    }

    /**
     * @param $meta
     * @param $queue
     * @param $storeId
     * @param $blockIds
     * @param $bulkUuid
     * @param mixed $processIds
     * @param $source
     *
     * @return OperationInterface
     */
    public function makeOperation(
        $meta,
        $queue,
        $storeId,
        $processIds,
        $bulkUuid,
        $processKey,
        $source = false
    ): OperationInterface {
        $dataToEncode = [
            'meta_information' => $meta,
            'process_ids' => $processIds,
            'source' => $source,
            'store_id' => $storeId
        ];

        $data = [
            'data' => [
                'bulk_uuid' => $bulkUuid,
                'topic_name' => $queue,
                'serialized_data' => $this->_serializer->serialize($dataToEncode),
                'status' => \Magento\Framework\Bulk\OperationInterface::STATUS_TYPE_OPEN,
            ],
        ];

        return $this->_operationFactory->create($data);
    }
}
