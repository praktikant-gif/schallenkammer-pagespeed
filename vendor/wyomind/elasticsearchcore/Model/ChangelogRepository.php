<?php

/**
 * Copyright © 2021 Wyomind. All rights reserved.
 * See LICENSE.txt for license details.
 */
namespace Wyomind\ElasticsearchCore\Model;

use Wyomind\ElasticsearchCore\Model\ResourceModel\Changelog as ChangelogResourceModel;
use Wyomind\ElasticsearchCore\Model\ResourceModel\Changelog\Collection;
use Wyomind\ElasticsearchCore\Model\ResourceModel\Changelog\CollectionFactory;
/**
 * Class ChangelogRepository
 * @package Wyomind\ElasticsearchCore\Model
 */
class ChangelogRepository
{
    /**
     * @var ChangelogFactory
     */
    protected $changelogFactory;
    public $changelogResourceModel;
    /**
     * @var CollectionFactory
     */
    protected $changelogCollectionFactory;
    public function __construct(
        \Wyomind\ElasticsearchCore\Helper\Delegate $wyomind,
        /** @delegation off */
        ChangelogFactory $changelogFactory,
        /** @delegation off */
        CollectionFactory $changelogCollectionFactory
    )
    {
        $wyomind->constructor($this, $wyomind, __CLASS__);
        $this->changelogFactory = $changelogFactory;
        $this->changelogCollectionFactory = $changelogCollectionFactory;
    }
    /**
     * @param $type
     * @param null $event
     * @return int
     */
    public function getNbEntities($type, $event = null)
    {
        /** @var Collection $collection */
        $collection = $this->changelogCollectionFactory->create();
        return $collection->getNbEntities($type, $event);
    }
    /**
     * @param $type
     * @return int
     */
    public function getNbEntitiesWaitingForIndexers($type)
    {
        /** @var Collection $collection */
        $collection = $this->changelogCollectionFactory->create();
        return $collection->getNbEntitiesWaitingForIndexers($type);
    }
    /**
     * @param $type
     * @param null $event
     * @return array
     */
    public function getEntityIds($type, $event = null)
    {
        $entityIds = [];
        /** @var Collection $collection */
        $collection = $this->changelogCollectionFactory->create();
        return $collection->getEntityIds($type, $event);
    }
    /**
     * @param $changelogIds
     */
    public function removeIds($changelogIds)
    {
        /** @var Collection $collection */
        $collection = $this->changelogCollectionFactory->create();
        $collection->removeIds($changelogIds);
    }
    /**
     * @param $type
     */
    public function removeType($type)
    {
        /** @var Collection $collection */
        $collection = $this->changelogCollectionFactory->create();
        $collection->removeType($type);
    }
}