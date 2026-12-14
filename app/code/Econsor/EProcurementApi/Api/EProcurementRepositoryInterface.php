<?php
declare(strict_types=1);
namespace Econsor\EProcurementApi\Api;

use Econsor\EProcurementApi\Api\Data\EProcurementInterface;
use Econsor\EProcurementApi\Api\Data\EProcurementSearchResultsInterface;
use Magento\Framework\Api\SearchCriteriaInterface;
use Magento\Framework\Exception\CouldNotSaveException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Exception\StateException;



/**
 * Interface EProcurementInterface
 * @package Econsor\EProcurementApi\Api\Data
 */
interface EProcurementRepositoryInterface
{


    /**
     * @param int $id
     * @return EProcurementInterface
     * @throws NoSuchEntityException
     */
    public function getById(int $id): EProcurementInterface;

    /**
     * @param EProcurementInterface $EProcurement
     * @return EProcurementInterface
     * @throws CouldNotSaveException
     * @throws NoSuchEntityException
     */
    public function save(EProcurementInterface $EProcurement): EProcurementInterface;

    /**
     * @param EProcurementInterface $EProcurement
     * @return $this
     * @throws StateException
     */
    public function delete(EProcurementInterface $EProcurement): EProcurementRepositoryInterface;

    /**
     * @param SearchCriteriaInterface $searchCriteria
     * @return EProcurementSearchResultsInterface
     */
    public function getList(SearchCriteriaInterface $searchCriteria): EProcurementSearchResultsInterface;


}
