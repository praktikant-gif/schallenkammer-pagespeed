<?php
declare(strict_types=1);
namespace Econsor\EProcurementApi\Api\Data;

use Magento\Framework\Api\ExtensibleDataInterface;


/**
 * Interface EProcurementInterface
 * @package Econsor\EProcurementApi\Api\Data
 */
interface EProcurementInterface extends ExtensibleDataInterface
{
    /**
     * String constants for property names
     */
    public const FIELD_ENTITY_ID = "entity_id";
    public const FIELD_SUPPLIER_AID = "supplier_aid";
    public const FIELD_E_CLASS_NR = "e_class_nr";
    public const FIELD_DESIGNATION = "designation";
    public const FIELD_VERSION = "version";


    /**
     * @return int|null
     */
    public function getId(): ?int;


    /**
     * @return string|null
     */
    public function getSupplierAid(): ?string;


    /**
     * @return int|null
     */
    public function getEClassNr(): ?int;


    /**
     * @return string|null
     */
    public function getDesignation(): ?string;

    /**
     * @return string|null
     */
    public function getVersion(): ?string;


}