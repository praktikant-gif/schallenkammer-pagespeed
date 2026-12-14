<?php

declare(strict_types=1);

namespace Magecomp\Hcaptcha\Model;

use Magento\Framework\App\Area;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\State;
use Magento\Framework\Exception\LocalizedException;
use Magecomp\Hcaptcha\Api\ValidateInterface;

class Validate implements ValidateInterface
{
    /**
     * @var Config
     */
    private $config;

    /**
     * @var State
     */
    private $state;

    /**
     * Validate constructor.
     * @param Config $config
     * @param State $state
     */
    public function __construct(
        Config $config,
        State $state = null
    ) {
        $this->config = $config;
        $this->state = $state ?: ObjectManager::getInstance()->get(State::class);
    }

    /**
     *
     * @param string $hcaptchaResponse
     * @param string $remoteIp
     * @return bool
     * @throws LocalizedException
     */
    public function validate($hcaptchaResponse, $remoteIp)
    {

        $secret = $this->config->getPrivateKey();

        if ($hcaptchaResponse) {


                $response = file_get_contents("https://hcaptcha.com/siteverify?secret=" . $secret . "&response=" . $hcaptchaResponse . "&remoteip=" . $_SERVER['REMOTE_ADDR']);
                $googleobj = json_decode($response);

                $verified = $googleobj->success;
                return true;
        } else {
            return false;
        }
    }
}
