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

namespace MageMe\WebForms\Api\Data;

interface StatisticsInterface
{
    /**#@+
     * Constants for keys of data array. Identical to the name of the getter in snake case
     */
    const ID = 'id';
    const ENTITY_ID = 'entity_id';
    const ENTITY_TYPE = 'entity_type';
    const CODE = 'code';
    const VALUE = 'value';
    /**#@-*/

    /**
     * Get id
     *
     * @return mixed
     * @noinspection PhpMissingReturnTypeInspection
     */
    public function getId();

    /**
     * Set id
     *
     * @param mixed $id
     * @return $this
     * @noinspection PhpMissingReturnTypeInspection
     * @noinspection PhpMissingParamTypeInspection
     */
    public function setId($id);

    /**
     * Get entityId
     *
     * @return int|null
     */
    public function getEntityId(): ?int;

    /**
     * Set entityId
     *
     * @param $entityId
     * @return $this
     */
    public function setEntityId($entityId): StatisticsInterface;

    /**
     * Get entityType
     *
     * @return string|null
     */
    public function getEntityType(): ?string;

    /**
     * Set entityType
     *
     * @param string $entityType
     * @return $this
     */
    public function setEntityType(string $entityType): StatisticsInterface;

    /**
     * Get code
     *
     * @return string|null
     */
    public function getCode(): ?string;

    /**
     * Set code
     *
     * @param string $code
     * @return $this
     */
    public function setCode(string $code): StatisticsInterface;

    /**
     * Get value
     *
     * @return string|null
     */
    public function getValue(): ?string;

    /**
     * Set value
     *
     * @param string|null $value
     * @return $this
     */
    public function setValue(?string $value): StatisticsInterface;
}