<?php
namespace Econsor\Schallenkammer\Helper;

use Magento\Directory\Helper\Data as DirectoryHelper;
use Magento\Directory\Model\Country;

class CountryListHelper extends \Magento\Framework\App\Helper\AbstractHelper
{

    /**
     * @var DirectoryHelper
     */
    protected $directoryHelper;

    /**
     * @param DirectoryHelper $directoryHelper
     */
    public function __construct(
        DirectoryHelper $directoryHelper
    )
    {
        $this->directoryHelper = $directoryHelper;
    }

    /**
     * Allowed Countries Getter.
     */
    public function getAllowedCountries()
    {
        $countries = [];

        /* @var Country $country */
        foreach ($this->directoryHelper->getCountryCollection() as $country) {
            $countries[] = [
                'value' => $country->getId(),
                'label' => $country->getName()
            ];
        }

        return $countries;
    }

    public function checkIfCountryIsAllowed()
    {
        return true;
        $showAddToCart = true;

        if(isset($_SERVER['HTTP_ACCEPT_LANGUAGE']))
        {
            $userLang = explode(';',$_SERVER['HTTP_ACCEPT_LANGUAGE']);
            $userLang = explode(',', $userLang[0]);
            $allowedCountries = $this->getAllowedCountries();

            $showAddToCart = false;

            foreach($allowedCountries as $allowedCountry)
            {
                if(strpos(strtolower($userLang[0]), strtolower($allowedCountry['value']))!==false)
                {
                    $showAddToCart=true;
                    break;
                }
            }
        }



        return $showAddToCart;
    }
}
