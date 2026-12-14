<?php
namespace Magecomp\Hcaptcha\Model;

use Magecomp\Hcaptcha\Api\HcaptchaInterface;

class Hcaptcha implements HcaptchaInterface
{
    protected $config;
    protected $tokenFactory;
  
    public function __construct(
        \Magecomp\Hcaptcha\Model\Config $config,
        \Magento\Integration\Model\Oauth\TokenFactory $tokenFactory
    ) {
        $this->config = $config;
        $this->tokenFactory = $tokenFactory;
    }

    public function getConfig($auth_token)
    {
        try {
            $isEnabled = $this->config->isEnabledFrontend();
            $token = $this->tokenFactory->create();
            if ($auth_token !== "") {
                $token->loadByToken($auth_token);
                $data = $token->getData();
                if (!$token->getData('entity_id') && $token->getData('admin_id')!='1') {
                    $response = [
                        'status'=> false ,
                        'message' => __("Invalid authorization token")
                    ];
                } else {
                    if (!$isEnabled) {
                        $response = [
                            'status'=>false,
                            'message' => __("Please Enable The Extension")
                        ];
                    }
                    $response = [
                        'is_active'=> $this->config->getConfigData(),
                        'status'=> $this->config->isEnabledFrontend(),
                        'message' => __("successfully get configuration")
                    ];
                }
            }
            return json_encode($response);
            
        } catch (\Expection $e) {
            $response = [
                'status'=>false,
                'message' => __($e->getMessage())
            ];
            return json_encode($response);
        }
    }
}
