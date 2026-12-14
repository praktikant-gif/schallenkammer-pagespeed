<?php
declare(strict_types=1);
namespace Econsor\EProcurement\Model;

use Econsor\EProcurementApi\Api\Data\EProcurementInterface;
use Econsor\EProcurement\Model\ResourceModel\EProcurement as ResourceModel;
use Magento\Framework\Model\AbstractExtensibleModel;


class EProcurement extends AbstractExtensibleModel implements EProcurementInterface{

	/**
     * @var string
     */
    protected $_eventPrefix = 'e_procurement_model';

	protected function _construct()
    {
        $this->_init(ResourceModel::class);
    }

    public function getId(): ?int
    {
        return (parent::getId() === null ? null : (int)parent::getId());
    }

    public function getSupplierAid(): ?string
    {
    	return $this->getData(self::FIELD_SUPPLIER_AID);
    }
	
	public function getEClassNr(): ?int
	{
		return $this->getData(self::FIELD_E_CLASS_NR);
	}

	public function getDesignation(): ?string
	{
		return $this->getData(self::FIELD_DESIGNATION);
	}

	public function getVersion(): ?string
	{
		return $this->getData(self::FIELD_VERSION);
	}

}