<?php

namespace CleverReach\CleverReachIntegration\Observer;

use Magento\Catalog\Model\Session;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Event\Observer;

/**
 * Class ProductViewObserver
 *
 * @package CleverReach\CleverReachIntegration\Observer
 */
class ProductViewObserver extends BaseObserver
{
    /** @var RequestInterface */
    private $request;

    /** @var Session */
    private $catalogSession;

    /**
     * ProductViewObserver constructor.
     *
     * @param RequestInterface $request
     * @param Session $catalogSession
     */
    public function __construct(
        RequestInterface $request,
        Session $catalogSession
    ) {
        $this->request = $request;
        $this->catalogSession = $catalogSession;
    }

    /**
     * @param Observer $observer
     */
    public function execute(Observer $observer): void
    {
        $crmailing = $this->request->getParam('crmailing');
        if (!empty($crmailing)) {
            // @phpstan-ignore-next-line
            $this->catalogSession->setData('mailingId', $crmailing);
        }
    }
}
