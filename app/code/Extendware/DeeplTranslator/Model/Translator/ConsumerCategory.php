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
namespace Extendware\DeeplTranslator\Model\Translator;

use Extendware\DeeplTranslator\Model\Translator\Category as translateCategory;
use Magento\Framework\Bulk\OperationManagementInterface;
use Magento\Framework\EntityManager\EntityManager;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\TemporaryStateExceptionInterface;
use Magento\Framework\MessageQueue\ConsumerConfiguration;
use Magento\Framework\Serialize\SerializerInterface;
use Psr\Log\LoggerInterface;

class ConsumerCategory extends ConsumerConfiguration
{
    /**
     * @var LoggerInterface
     */
    protected $_logger;

    /**
     * @var translateCategory
     */
    protected $_translateCategory;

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
     * @param Category $translateCategory
     * @param EntityManager $entityManager
     */
    public function __construct(
        OperationManagementInterface $operationManagement,
        LoggerInterface $logger,
        SerializerInterface $serializer,
        translateCategory $translateCategory,
        EntityManager $entityManager
    ) {
        $this->_logger = $logger;
        $this->_serializer = $serializer;
        $this->_operationManagement = $operationManagement;
        $this->_translateCategory = $translateCategory;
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
        $categoryIds = $data['process_ids'];
        $storeId = $data['store_id'];

        foreach ($categoryIds as $categoryId) {
            $this->_logger->critical('Category Translation for:' . $categoryId);

            try {
                $this->_translateCategory->translateCategory($categoryId, $storeId);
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
                        'Sorry, something went wrong during category attributes update. Please see log for details.'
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
                $message = __('Sorry, something went wrong during category attributes update. Please see log for details.');
            }
        }

        $operation->setStatus($status ?? $operation::STATUS_TYPE_COMPLETE)
            ->setErrorCode($errorCode ?? null)
            ->setResultMessage($message ?? null);
        $this->_entityManager->save($operation);
    }
}
