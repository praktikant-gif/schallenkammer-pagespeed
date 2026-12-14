<?php

namespace Magecomp\Hcaptcha\Model\Provider\Failure\RedirectUrl;

use Magecomp\Hcaptcha\Model\Provider\Failure\RedirectUrlProviderInterface;
use Magento\Framework\App\Response\RedirectInterface;

class RefererProvider implements RedirectUrlProviderInterface
{
    /**
     * @var RedirectInterface
     */
    private $redirect;

    /**
     * RefererProvider constructor.
     * @param RedirectInterface $redirect
     */
    public function __construct(
        RedirectInterface $redirect
    ) {
        $this->redirect = $redirect;
    }

    /**
     * Get redirection URL
     * @return string
     */
    public function execute()
    {
        return $this->redirect->getRedirectUrl();
    }
}
