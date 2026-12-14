<?php

namespace CleverReach\CleverReachIntegration\Block\Adminhtml\Content;

use CleverReach\CleverReachIntegration\Helper\Url;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Authorization\Http\UserProxy;
use CleverReach\CleverReachIntegration\IntegrationCore\BusinessLogic\Dashboard\Contracts\DeepLinks;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Exceptions\BaseException;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\LogContextData;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\Logger\Logger;
use CleverReach\CleverReachIntegration\IntegrationCore\Infrastructure\ServiceRegister;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\UrlInterface;
use Magento\Framework\View\Element\Template;

/**
 * Class Forms
 *
 * @package CleverReach\CleverReachIntegration\Block\Adminhtml\Content
 */
class Forms extends Template
{
    /**
     * @var Url
     */
    private $url;

    /**
     * @var UrlInterface
     */
    private $backendUrl;

    /**
     * Forms constructor.
     *
     * @param Template\Context $context
     * @param Url $url
     * @param UrlInterface $backendUrl
     * @param mixed[] $data
     */
    public function __construct(
        Template\Context $context,
        Url $url,
        UrlInterface $backendUrl,
        array $data
    ) {
        parent::__construct($context, $data);
        $this->url = $url;
        $this->backendUrl = $backendUrl;
    }

    /**
     * Sets up values for forms section on Forms page.
     *
     * @return mixed[]
     */
    public function getFormsConfig(): ?array
    {
        try {
            return [
                'redirectUrl' => $this->backendUrl->getUrl('cleverreach/dashboard/redirect'),
                'saveUrl' => $this->url->getFrontUrl('cleverreach/forms/save'),
                'addUrl' => DeepLinks::CLEVERREACH_FORMS_URL,
                'editUrl' => DeepLinks::CLEVERREACH_EDIT_FORM_URL,
                'doiActivationCleverReachWarning' => !$this->isUserDataComplete() ? __(
                    'Double opt-in can not be activated since your CleverReach® account is not verified yet. Please contact our support.'
                ) : '',
            ];
        } catch (NoSuchEntityException $e) {
            Logger::logError(
                "Unable to return forms configuration: {$e->getMessage()}",
                'Integration',
                [new LogContextData('trace', $e->getTraceAsString())]
            );
        }

        return [];
    }

    /**
     * Checks if user data is complete.
     *
     * @return bool
     */
    private function isUserDataComplete(): bool
    {
        try {
            $userInfo = $this->getUserProxy()->getUserInfo();
        } catch (BaseException $e) {
            Logger::logError($e->getMessage(), 'Integration');
            return false;
        }

        return $userInfo->getFirstName() && $userInfo->getLastName() && $userInfo->getStreet()
            && $userInfo->getZip() && $userInfo->getCompany() && $userInfo->getCity() && $userInfo->getPhone(
            ) && $userInfo->getCountry();
    }

    /**
     * @return UserProxy
     */
    private function getUserProxy(): UserProxy
    {
        /** @var UserProxy $proxy */
        $proxy = ServiceRegister::getService(UserProxy::class);

        return $proxy;
    }
}
