<?php

namespace CleverReach\CleverReachIntegration\Block\Checkout;

use CleverReach\CleverReachIntegration\Services\BusinessLogic\Automation\StoreAutomationService;
use Magento\Checkout\Block\Checkout\LayoutProcessorInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Class SubscribeLayoutProcessor
 *
 * @package CleverReach\CleverReachIntegration\Block\Checkout
 */
class SubscribeLayoutProcessor implements LayoutProcessorInterface
{
    /**
     * @var StoreAutomationService
     */
    private $storeAutomationService;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @param StoreAutomationService $storeAutomationService
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        StoreAutomationService $storeAutomationService,
        StoreManagerInterface $storeManager
    ) {
        $this->storeAutomationService = $storeAutomationService;
        $this->storeManager = $storeManager;
    }

    /**
     * @param mixed[] $jsLayout
     *
     * @return mixed[]
     *
     * @throws NoSuchEntityException
     */
    public function process($jsLayout): array
    {
        $storeId = $this->storeManager->getStore()->getId();
        $storeAutomation = $this->storeAutomationService->get($storeId);

        $isCheckoutVisible = $storeAutomation &&
            $storeAutomation->getStatus() === 'created' &&
            $storeAutomation->isActive();

        $jsLayoutSubscribe = [
            'components' => [
                'checkout' => [
                    'children' => [
                        'steps' => [
                            'children' => [
                                'billing-step' => [
                                    'children' => [
                                        'payment' => [
                                            'children' => [
                                                'customer-email' => [
                                                    'config' => [
                                                        'template' => 'CleverReach_CleverReachIntegration/form/element/email'
                                                    ],
                                                    'children' => [
                                                        'newsletter-subscribe' => [
                                                            'config' => [
                                                                'checkoutLabel' => __('Subscribe to newsletter'),
                                                                'checked' => 0,
                                                                'visible' => $isCheckoutVisible,
                                                                'changeable' => 1,
                                                                'template' => 'CleverReach_CleverReachIntegration/form/element/newsletter-subscribe'
                                                            ],
                                                            'component' => 'Magento_Ui/js/form/form',
                                                            'displayArea' => 'newsletter-subscribe',
                                                        ]
                                                    ]
                                                ]
                                            ]
                                        ]
                                    ]
                                ],
                                'shipping-step' => [
                                    'children' => [
                                        'shippingAddress' => [
                                            'children' => [
                                                'customer-email' => [
                                                    'config' => [
                                                        'template' => 'CleverReach_CleverReachIntegration/form/element/email'
                                                    ],
                                                    'children' => [
                                                        'newsletter-subscribe' => [
                                                            'config' => [
                                                                'checkoutLabel' => __('Subscribe to newsletter'),
                                                                'checked' => 0,
                                                                'visible' => $isCheckoutVisible,
                                                                'changeable' => 1,
                                                                'template' => 'CleverReach_CleverReachIntegration/form/element/newsletter-subscribe'
                                                            ],
                                                            'component' => 'Magento_Ui/js/form/form',
                                                            'displayArea' => 'newsletter-subscribe',
                                                        ]
                                                    ]
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ]
        ];

        return array_merge_recursive($jsLayout, $jsLayoutSubscribe);
    }
}
