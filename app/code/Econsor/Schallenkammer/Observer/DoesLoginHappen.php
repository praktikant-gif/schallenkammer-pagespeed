<?php

namespace Econsor\Schallenkammer\Observer;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\App\Http\Context as HttpContext;
use Econsor\Schallenkammer\Encryption\AESUtils;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Econsor\Schallenkammer\Model\UserDataFactory;
use Econsor\Schallenkammer\Model\UserData;
use Magento\Catalog\Model\Product;
use Magento\Customer\Api\AddressRepositoryInterface;
use Econsor\Schallenkammer\Model\ResourceModel\UserData as UserDataResourceModel;
use Magento\Customer\Model\CustomerFactory;

class DoesLoginHappen implements ObserverInterface
{
    /**
     * @var HttpContext
     */
    private $httpContext;

    /**
     * @var CustomerRepositoryInterface
     */
    protected $customerRepository;

    private UserDataFactory $userDataFactory;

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
    private Observer $observer;
    private string $portal;

    private string $connection;

    private array $result;
    private Product $product;

    private $addressRepository;

    private UserDataResourceModel $userDataResourceModel;

    private CustomerFactory $customer;



    public function __construct(
        Observer                             $observer,
        HttpContext                          $httpContext,
        CustomerRepositoryInterface          $customerRepository,
        UserDataFactory                      $userDataFactory,
        AESUtils                             $aesUtils,
        Product                              $product,
        AddressRepositoryInterface           $addressRepository,
        UserDataResourceModel                $userDataResourceModel,
        CustomerFactory                      $customer

    )
    {
        $this->observer = $observer;
        $this->httpContext = $httpContext;
        $this->customerRepository = $customerRepository;
        $this->userDataFactory = $userDataFactory;
        $this->aesUtils = $aesUtils;
        $this->portal = "https://". self::PORTAL .".partcommunity.com";
        $this->product = $product;
        $this->addressRepository = $addressRepository;
        $this->userDataResourceModel = $userDataResourceModel;
        $this->customer = $customer;

    }

    public function execute(Observer $observer)
    {
        $customer = $observer->getEvent()->getCustomer();
        if($customer) {
            $this->initiateLogin($customer);
        }
    }

    public function getAesKeyString() {
        $keyData = json_decode(self::AES_KEY, true);
        return $keyData['aesKeyString'];
    }

    public function isLoggedIn()
    {
        return $this->httpContext->getValue('customer_id') !== null;
    }
    private function getGenTime() {
        return round((time() / 60), 0, PHP_ROUND_HALF_UP);
    }
    public function getCustomerEmail()
    {
        if ($this->isLoggedIn()) {
            $customerId = $this->httpContext->getValue('customer_id');
            if ($customerId) {
                try {
                    $customer = $this->customerRepository->getById($customerId);
                    return $customer->getEmail();
                } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                    return null;
                }
            }
        }
        return null;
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
    public function initiateLogin($customer){
        $iframeBaseURL = "https://schallenkammer-embedded.partcommunity.com/3d-cad-models?catalog=schallenkammer";
        $iframeBaseCreatURL = "https://schallenkammer-embedded.partcommunity.com/PARTcommunityAPI/UserRemoteServlet?topic=create&portal=schallenkammer-embedded&";
        $iframeBaseLoginURL = "https://schallenkammer-embedded.partcommunity.com/3d-cad-models";
        $customerEmail = $this->isLoggedIn() ? $this->getCustomerEmail() : '';

        $userDataModel = $this->userDataFactory->create();
        $this->userDataResourceModel->load($userDataModel, $customer->getEntityId(), 'customer_id');
        if (!$userDataModel->getEntityId()) {
            $encryptedData = $this->generateEncryptedData('create', $customer->getEmail());
            $createUserURL = $iframeBaseCreatURL . 'data=' . $encryptedData;
            $createUserCurl = curl_init($createUserURL);
            curl_setopt($createUserCurl, CURLOPT_RETURNTRANSFER, true);
            $createUserCurlReturn = curl_exec($createUserCurl);
            $userDataModel->setAcceptedConditions(1);
            $userDataModel->setCustomerId($customer->getEntityId());
            try{
                $this->userDataResourceModel->save($userDataModel);
            } catch (\Throwable $e) {

            }
        }
    }

    public function getCustomerDetails()
    {
        if ($this->isLoggedIn()) {
            $customerId = $this->httpContext->getValue('customer_id');
            try {
                $customer = $this->customerRepository->getById($customerId);
                $customerAddress = $customer->getDefaultBilling() ?? $customer->getDefaultShipping() ?? null;
                if ($customerAddress) {
                    try {
                        $customerAddress = $this->addressRepository->getById($customerAddress);
                    }
                    catch (\Throwable $e) {
                        $customerAddress = null;
                    }
                }
                $returnArray = [
                    'email' => $customer->getEmail(),
                    'firstName' => $customer->getFirstname(),
                    'lastName' => $customer->getLastname(),
                    'country' => $customer->getCustomAttribute('country') ? $customer->getCustomAttribute('country')->getValue() : 'DE',
                    'language' => $customer->getCustomAttribute('language') ? $customer->getCustomAttribute('language')->getValue() : 'de',
                    'phone' => ' ',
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

    public function getCustomerDetailsEc($email)
    {
            try {
                $customer = $this->customer->create()->loadByEmail($email);
                $customerAddress = $customer->getDefaultBilling() ?? $customer->getDefaultShipping() ?? null;
                if ($customerAddress) {
                    try {
                        $customerAddress = $this->addressRepository->getById($customerAddress);
                    }
                    catch (\Throwable $e) {
                        $customerAddress = null;
                    }
                }
                $returnArray = [
                    'email' => $customer->getEmail(),
                    'firstName' => $customer->getFirstname(),
                    'lastName' => $customer->getLastname(),
                    'country' => $customer->getCustomAttribute('country') ? $customer->getCustomAttribute('country')->getValue() : 'DE',
                    'language' => $customer->getCustomAttribute('language') ? $customer->getCustomAttribute('language')->getValue() : 'de',
                    'phone' => ' ',
                ];
                if ($customerAddress) {
                    $returnArray['phone'] = $customerAddress->getTelephone();
                }
                return $returnArray;
            } catch (\Magento\Framework\Exception\NoSuchEntityException $e) {
                return null;
            }
        #}
        return null;
    }
    public function createXML($topic, $email)
    {
        $customerDetails = $this->getCustomerDetailsEc($email);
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
            $this->appendSubNode($xml, $DataToken, "newsdesired", "0");
        }

        $gentimemin = $this->getGenTime();
        $this->appendSubNode($xml, $DataToken, "gentimemin", $gentimemin);

        return $this->replaceNewline($xml->saveXML());
    }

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


//    ------------------------------------------------------------EXECUTE FUNCTION-----------------------------------------------------------------------------------

}