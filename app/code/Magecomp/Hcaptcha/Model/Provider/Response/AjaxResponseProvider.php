<?php

namespace Magecomp\Hcaptcha\Model\Provider\Response;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\Json\DecoderInterface;
use Magecomp\Hcaptcha\Model\Provider\ResponseProviderInterface;

class AjaxResponseProvider implements ResponseProviderInterface
{
    /**
     * @var RequestInterface
     */
    private $request;

    /**
     * @var DecoderInterface
     */
    private $decoder;

    /**
     * AjaxResponseProvider constructor.
     * @param RequestInterface $request
     * @param DecoderInterface $decoder
     */
    public function __construct(
        RequestInterface $request,
        DecoderInterface $decoder
    ) {
        $this->request = $request;
        $this->decoder = $decoder;
    }

    /**
     *      * @return string
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function execute()
    {
        if ($content = $this->request->getContent()) {
            try {
                $jsonParams = $this->decoder->decode($content);

                if (isset($jsonParams['h-captcha-response'])) {
                    return $jsonParams['h-captcha-response'];
                }
            } catch (\Exception $e) {
                return '';
            }
        }

        return '';
    }
}
