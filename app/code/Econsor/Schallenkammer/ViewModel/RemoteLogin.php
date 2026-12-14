<?php
namespace Econsor\Schallenkammer\ViewModel;

use Magento\Customer\Api\AddressRepositoryInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Econsor\Schallenkammer\Encryption\AESUtils;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;

class RemoteLogin implements ArgumentInterface
{
    /**
     * @var HttpContext
     */
    private $httpContext;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $customerRepository;

    /**
     * @var AESUtils
     */
    private $aesUtils;

    private const PORTAL = 'schallenkammer-embedded';

    private const AES_KEY = '{
        "aesKeyString":"tcfCD15313B6PG1SNIdX3206LE4L5c7g",
        "mode":"GCM",
        "size":256
    }';

    private $portal; 

    private $addressRepository;

    public function __construct(
        HttpContext $httpContext,
        CustomerRepositoryInterface $customerRepository,
        AESUtils $aesUtils,
        AddressRepositoryInterface $addressRepository

    ) {
        $this->httpContext = $httpContext;
        $this->customerRepository = $customerRepository;
        $this->aesUtils = $aesUtils;
        $this->portal = "https://". self::PORTAL .".partcommunity.com";
        $this->addressRepository = $addressRepository;
    }

    // Decode as associative array
    public function getAesKeyString() {
        $keyData = json_decode(self::AES_KEY, true);
        return $keyData['aesKeyString'];
    }

    public function isLoggedIn()
    {
        return $this->httpContext->getValue('customer_id') !== null;
    }

    public function getCustomerDetails()
    {
        if ($this->isLoggedIn()) {
            $customerId = $this->httpContext->getValue('customer_id');
            try {
                $customer = $this->customerRepository->getById($customerId);
                $customerAddress = $customer->getDefaultBilling() ?? $customer->getDefaultShipping() ?? null;
                if ($customerAddress) {
                    $customerAddress = $this->addressRepository->getById($customerAddress);
                }
                $returnArray = [
                    'email' => $customer->getEmail(),
                    'firstName' => $customer->getFirstname(),
                    'lastName' => $customer->getLastname(),
                    'country' => $customer->getCustomAttribute('country') ? $customer->getCustomAttribute('country')->getValue() : 'DE',
                    'language' => $customer->getCustomAttribute('language') ? $customer->getCustomAttribute('language')->getValue() : 'de',
                    'phone' => '',
                ];
                if ($customerAddress) {
                    $returnArray['phone'] = $customerAddress->getTelephone();
                }
                return $returnArray;
            } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                return null;
            }
        }
        return null;
    }
    private function getGenTime() {
        return round((time() / 60), 0, PHP_ROUND_HALF_UP);
    }
    function getLoginToken($username){
        $time = $this->getGenTime();
        $loginToken = $username."||"."0"."||".$time;
        $this->aesUtils->encrypt($loginToken, $this->getAesKeyString());
    }
    private function replaceNewline($string) {
        file_put_contents(BP.'/var/log/cadenasxml.log', $string);
        return str_replace(array("\r", "\r\n", "\n"), '', $string);
    }

    private function encrypt($plain) {
        return urlencode($this->aesUtils->encrypt($plain, $this->getAesKeyString()));
    }

    private function createXML($topic, $email)
    {
        $customerDetails = $this->getCustomerDetails();
        // Create XML
        $xml = new \DomDocument("1.0","UTF-8");
        // Create the root Element
        $DataToken = $xml->createElement("DataToken");
        $xml->appendChild($DataToken);
        $this->appendSubNode($xml, $DataToken, "username", $email);
        if ($customerDetails && ($topic == 'create' || $topic == 'update')) {
            $this->appendSubNode($xml, $DataToken, "email", $email);
            $this->appendSubNode($xml, $DataToken, "nopassword", "1");
            $this->appendSubNode($xml, $DataToken, "country", $customerDetails['country']);
            $this->appendSubNode($xml, $DataToken, "language", $customerDetails['language']);
            $this->appendSubNode($xml, $DataToken, "activate", '1');
            $this->appendSubNode($xml, $DataToken, "firstname", $customerDetails['firstName']);
            $this->appendSubNode($xml, $DataToken, "lastname", $customerDetails['lastName']);
            $this->appendSubNode($xml, $DataToken, "phone", $customerDetails['phone']);

            /*$this->appendSubNode($xml, $DataToken, "title", " ");
            $this->appendSubNode($xml, $DataToken, "company", " ");
            $this->appendSubNode($xml, $DataToken, "street", " ");
            $this->appendSubNode($xml, $DataToken, "zip", " ");
            $this->appendSubNode($xml, $DataToken, "city", " ");
            $this->appendSubNode($xml, $DataToken, "state", " ");
            $this->appendSubNode($xml, $DataToken, "fax", " ");*/
            $this->appendSubNode($xml, $DataToken, "newsdesired", "0");
        }

        $gentimemin = $this->getGenTime();
        $this->appendSubNode($xml, $DataToken, "gentimemin", $gentimemin);

        return $this->replaceNewline($xml->saveXML());
    }

    /**
     * Appends a subnode with CDATA to a given element in a given XML DomDocument
     */
    private function appendSubNode(&$xmldoc, &$element, $subnodename, $subnodeCDATA)
    {
        // Create child nodes of DataToken
        $subnode = $xmldoc->createElement($subnodename);
        $element->appendChild($subnode);
        // Create CDATA Sections with content and append them to the subnode
        $cdatanode = $xmldoc->createCDATASection($subnodeCDATA);
        $subnode->appendChild($cdatanode);
        $subnode->appendChild($cdatanode);
    }

    public function generateEncryptedData($topic, $email) {
        $xmlData = $this->createXML($topic, $email);
        $encodedData = $this->encrypt($xmlData);
        return $encodedData;
    }

    public function generateRlogintoken($email) {
        $currentTime = $this->getGenTime();
        $loginToken = $email . "||0||" . $currentTime;
        return $this->encrypt($loginToken);
    }
}