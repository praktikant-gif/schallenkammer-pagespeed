<?php

namespace Econsor\EProcurement\Controller\Index;
 
use \Magento\Framework\App\Http\Context as HttpContext;
use \Magento\Framework\UrlInterface;
use \Magento\Framework\App\Action\Context;
use \Magento\Framework\App\Action\Action;
use \Magento\Customer\Model\Session as CustomerSession;
use \Magento\Framework\App\Action\HttpGetActionInterface;

class Index extends Action implements HttpGetActionInterface
{

    /**
     * @var \Magento\Framework\App\Http\Context
     */
    protected $httpContext;
	protected $urlInterface;
	protected $customerSession;

    public function __construct(
        HttpContext     $httpContext,
        UrlInterface    $urlInterface,
        CustomerSession $customerSession,
        Context         $context,
        array           $data = []
    )
    {
        $this->httpContext      = $httpContext;
        $this->urlInterface     = $urlInterface;
        $this->customerSession  = $customerSession;
        parent::__construct($context);
    }

    public function getCurrentUrl() {
        return $this->urlInterface->getCurrentUrl();
    }

    private function before ($first, $searchString) {
        return substr($searchString, 0, strpos($searchString, $first));
    }

    private function after ($first, $searchString) {
        if (!is_bool(strpos($searchString, $first)))
        return substr($searchString, strpos($searchString,$first)+strlen($first));
    }

    private function between ($first, $that, $searchString){
        return $this->before($that, $this->after($first, $searchString));
    }

    public function execute() {
        $crntUrl = $this->getCurrentUrl();
        file_put_contents(BP . '/var/log/eproc.log', $crntUrl . PHP_EOL, FILE_APPEND);
        if(str_contains($crntUrl, "ID=") && str_contains($crntUrl, "USERNAME=") && str_contains($crntUrl, "EMAIL=") && str_contains($crntUrl, "HOOK_URL=")){
            $userId = $this->between('ID=', '&', $crntUrl);
            $userName = $this->between('USERNAME=', '&', $crntUrl);
            $eMail = $this->between('EMAIL=', '&', $crntUrl);
            $hookUrl = $this->after('HOOK_URL=', $crntUrl);
            $eProcDataArray = [
                'user_id' => $userId ,
                'user_name' => $userName ,
                'email' => $eMail ,
                'hook_url' => $hookUrl,
            ];
            setcookie('WescaleUser', true, 0, '/');
            $this->customerSession->setEProcData(json_encode($eProcDataArray));
        }
        $this->_redirect('');
    }
}
