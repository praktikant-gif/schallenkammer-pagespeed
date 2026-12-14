<?php
/*
 * web-vision GmbH
 * Do not edit or add to this file if you wish to upgrade Magento to newer
 * versions in the future. If you wish to customize Magento for your
 * needs please refer to https://www.web-vision.de for more information.
 * @block    Extendware
 * @copyright   Copyright (c) 2001-2022 web-vision GmbH (https://www.web-vision.de)
 * @author      Parth Trivedi <parth@web-vision.de>
 */
namespace Extendware\DeeplTranslator\Model\Translator;

use Extendware\DeeplTranslator\Model\Translator\Block as translateBlock;
use Magento\Framework\Bulk\OperationManagementInterface;
use Magento\Framework\EntityManager\EntityManager;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\TemporaryStateExceptionInterface;
use Magento\Framework\MessageQueue\ConsumerConfiguration;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

class ConsumerBlock extends ConsumerConfiguration
{
    /**
     * @var LoggerInterface
     */
    protected $_logger;

    /**
     * @var translateBlock
     */
    protected $_translateBlock;

    /**
     * @var SerializerInterface
     */
    protected $_serializer;

    /**
     * @var OperationManagementInterface
     */
    protected $_operationManagement;

    /**
     * @var EntityManager
     */
    protected $_entityManager;

    /**
     * @param OperationManagementInterface $operationManagement
     * @param LoggerInterface $logger
     * @param SerializerInterface $serializer
     * @param Block $translateBlock
     * @param EntityManager $entityManager
     */
    public function __construct(
        OperationManagementInterface $operationManagement,
        LoggerInterface $logger,
        SerializerInterface $serializer,
        translateBlock $translateBlock,
        EntityManager $entityManager
    ) {
        $this->_logger = $logger;
        $this->_serializer = $serializer;
        $this->_operationManagement = $operationManagement;
        $this->_translateBlock = $translateBlock;
        $this->_entityManager = $entityManager;
    }

    /**
     * @param \Magento\AsynchronousOperations\Api\Data\OperationInterface $operation
     *
     * @throws \Exception
     *
     * @return void
     */
    public function process(\Magento\AsynchronousOperations\Api\Data\OperationInterface $operation)
    {
        $serializedData = $operation->getSerializedData();
        $data = $this->_serializer->unserialize($serializedData);
        $blockIds = $data['process_ids'];
        $storeId = $data['store_id'];

        foreach ($blockIds as $blockId) {
            $this->_logger->critical('Block Translation for:' . $blockId);

            try {
                $this->_translateBlock->translateBlock($blockId, $storeId);
            } catch (\Zend_Db_Adapter_Exception $e) {
                $this->_logger->critical($e->getMessage());

                if ($e instanceof \Magento\Framework\DB\Adapter\LockWaitException
                    || $e instanceof \Magento\Framework\DB\Adapter\DeadlockException
                    || $e instanceof \Magento\Framework\DB\Adapter\ConnectionException
                ) {
                    $status = $operation::STATUS_TYPE_RETRIABLY_FAILED;
                    $errorCode = $e->getCode();
                    $message = $e->getMessage();
                } else {
                    $status = $operation::STATUS_TYPE_NOT_RETRIABLY_FAILED;
                    $errorCode = $e->getCode();
                    $message = __(
                        'Sorry, something went wrong during block blocks update. Please see log for details.'
                    );
                }
            } catch (NoSuchEntityException $e) {
                $this->_logger->critical($e->getMessage());
                $status = ($e instanceof TemporaryStateExceptionInterface)
                    ? $operation::STATUS_TYPE_RETRIABLY_FAILED
                    : $operation::STATUS_TYPE_NOT_RETRIABLY_FAILED;
                $errorCode = $e->getCode();
                $message = $e->getMessage();
            } catch (LocalizedException $e) {
                $this->_logger->critical($e->getMessage());
                $status = $operation::STATUS_TYPE_NOT_RETRIABLY_FAILED;
                $errorCode = $e->getCode();
                $message = $e->getMessage();
            } catch (\Exception $e) {
                $this->_logger->critical($e->getMessage());
                $status = $operation::STATUS_TYPE_NOT_RETRIABLY_FAILED;
                $errorCode = $e->getCode();
                $message = __('Sorry, something went wrong during block blocks update. Please see log for details.');
            }
        }

        $operation->setStatus($status ?? $operation::STATUS_TYPE_COMPLETE)
            ->setErrorCode($errorCode ?? null)
            ->setResultMessage($message ?? null);
        $this->_entityManager->save($operation);
    }
}
