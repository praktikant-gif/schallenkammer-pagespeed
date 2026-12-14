<?php
/**
 * MageMe
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the MageMe.com license that is
 * available through the world-wide-web at this URL:
 * https://mageme.com/license
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to a newer
 * version in the future.
 *
 * Copyright (c) MageMe (https://mageme.com)
 **/

namespace MageMe\WebForms\Helper\Result;


use MageMe\Core\Helper\ConfigHelper as CoreConfigHelper;
use MageMe\Core\Helper\NetworkHelper;
use MageMe\WebForms\Api\Data\FieldInterface;
use MageMe\WebForms\Api\Data\FileDropzoneInterface;
use MageMe\WebForms\Api\Data\FormInterface;
use MageMe\WebForms\Api\Data\ResultInterface;
use MageMe\WebForms\Api\FieldRepositoryInterface;
use MageMe\WebForms\Api\FileDropzoneRepositoryInterface;
use MageMe\WebForms\Api\ResultRepositoryInterface;
use MageMe\WebForms\Api\Utility\Field\ContactInterface;
use MageMe\WebForms\Config\Options\Result\ApprovalStatus;
use MageMe\WebForms\Config\Options\Result\Permission;
use MageMe\WebForms\Controller\ResultAction;
use MageMe\WebForms\Helper\ConfigHelper;
use MageMe\WebForms\Helper\SurveyHelper;
use MageMe\WebForms\Mail\AdminNotification;
use MageMe\WebForms\Mail\CustomerNotification;
use MageMe\WebForms\Model\Field\AbstractField;
use MageMe\WebForms\Model\Result;
use MageMe\WebForms\Model\ResultFactory;
use Magento\Customer\Model\Session;
use Magento\Customer\Model\SessionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Message\ManagerInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManager;
use Psr\Log\LoggerInterface;


class PostHelper
{
    /**
     * @var RequestInterface
     */
    protected $request;

    /**
     * @var ManagerInterface
     */
    protected $messageManager;

    /**
     * @var StoreManager
     */
    protected $storeManager;

    /**
     * @var CoreConfigHelper
     */
    protected $coreConfigHelper;

    /**
     * @var ResultFactory
     */
    protected $resultFactory;

    /**
     * @var ResultRepositoryInterface
     */
    protected $resultRepository;

    /**
     * @var SurveyHelper
     */
    protected $surveyHelper;
    /**
     * @var NetworkHelper
     */
    protected $networkHelper;

    /**
     * @var CustomerNotification
     */
    protected $customerNotification;

    /**
     * @var AdminNotification
     */
    protected $adminNotification;

    /**
     * @var \Magento\Framework\Event\ManagerInterface
     */
    protected $eventManager;

    /**
     * @var FieldRepositoryInterface
     */
    protected $fieldRepository;

    /**
     * @var ScopeConfigInterface
     */
    protected $scopeConfig;

    /**
     * @var SessionFactory
     */
    protected $customerSessionFactory;

    /**
     * @var Session
     */
    private $customerSession;

    /**
     * @var bool
     */
    private $customerIdFromPost = false;
    /**
     * @var LoggerInterface
     */
    private $logger;

    /**
     * @var ConfigHelper
     */
    private $configHelper;

    /**
     * @var FileDropzoneRepositoryInterface
     */
    private $fileDropzoneRepository;


    /**
     * PostHelper constructor.
     *
     * @param FileDropzoneRepositoryInterface $fileDropzoneRepository
     * @param ConfigHelper $configHelper
     * @param CustomerNotification $customerNotification
     * @param AdminNotification $adminNotification
     * @param NetworkHelper $networkHelper
     * @param SurveyHelper $surveyHelper
     * @param ResultRepositoryInterface $resultRepository
     * @param ResultFactory $resultFactory
     * @param CoreConfigHelper $coreConfigHelper
     * @param StoreManager $storeManager
     * @param ManagerInterface $messageManager
     * @param RequestInterface $request
     * @param \Magento\Framework\Event\ManagerInterface $eventManager
     * @param FieldRepositoryInterface $fieldRepository
     * @param SessionFactory $sessionFactory
     * @param ScopeConfigInterface $scopeConfig
     * @param LoggerInterface $logger
     */
    public function __construct(
        FileDropzoneRepositoryInterface           $fileDropzoneRepository,
        ConfigHelper                              $configHelper,
        CustomerNotification                      $customerNotification,
        AdminNotification                         $adminNotification,
        NetworkHelper                             $networkHelper,
        SurveyHelper                              $surveyHelper,
        ResultRepositoryInterface                 $resultRepository,
        ResultFactory                             $resultFactory,
        CoreConfigHelper                          $coreConfigHelper,
        StoreManager                              $storeManager,
        ManagerInterface                          $messageManager,
        RequestInterface                          $request,
        \Magento\Framework\Event\ManagerInterface $eventManager,
        FieldRepositoryInterface                  $fieldRepository,
        SessionFactory                            $sessionFactory,
        ScopeConfigInterface                      $scopeConfig,
        LoggerInterface                           $logger
    )
    {
        $this->request                = $request;
        $this->messageManager         = $messageManager;
        $this->storeManager           = $storeManager;
        $this->coreConfigHelper       = $coreConfigHelper;
        $this->resultFactory          = $resultFactory;
        $this->resultRepository       = $resultRepository;
        $this->surveyHelper           = $surveyHelper;
        $this->networkHelper          = $networkHelper;
        $this->adminNotification      = $adminNotification;
        $this->customerNotification   = $customerNotification;
        $this->eventManager           = $eventManager;
        $this->fieldRepository        = $fieldRepository;
        $this->scopeConfig            = $scopeConfig;
        $this->customerSessionFactory = $sessionFactory;
        $this->logger                 = $logger;
        $this->configHelper           = $configHelper;
        $this->fileDropzoneRepository = $fileDropzoneRepository;
    }

    /**
     * @param FormInterface $form
     * @param array $config
     * @return bool|Result
     */
    public function savePostResult(FormInterface $form, array $config = [])
    {
        $result = $this->postResult($form, $config);
        return $result['model'] ?: false;
    }

    /**
     * TODO: comment
     *
     * @param FormInterface $form
     * @param array $config
     * @return array
     */
    public function postResult(FormInterface $form, array $config = []): array
    {
        $resultData = [
            'success' => false,
            'errors'  => [],
            'model'   => false,
        ];
        try {
            $postData           = $this->getPost($form, $config);
            $result             = empty($postData['result_id']) ? $this->resultFactory->create()->setFormId($form->getId()) :
                $this->resultRepository->getById($postData['result_id']);
            $isNewResult        = !$result->getId();
            $isNeedNotification = $isNewResult && $this->configHelper->getEmailAsyncSending() && !$form->getIsSubmissionsNotStored();
            $result->setIsNeedNotification($isNeedNotification);
            $result->setFieldsToFieldsets($form->_getFieldsToFieldsets());

            // set empty values, so It's possible to save deselected fields
            if (!$isNewResult) {
                $result->addFieldArray(false);
                foreach ($result->getData('field') as $key => $value) {
                    if (!array_key_exists($key, $postData['field'])) {
                        $postData['field'][$key] = '';
                    }
                }
            }

            if (empty($postData['field'])) {
                $postData['field'] = [];
            }

            $errors = $this->validatePostResult($form, $postData, $config);

            $validate = new DataObject();
            $validate->setData('errors', $errors);
            $this->eventManager->dispatch('webforms_validate_post_result', ['form' => $form, 'postData' => $postData, 'validate' => $validate]);
            $errors = $validate->getData('errors');

            if (count($errors)) {
                foreach ($errors as $error) {
                    $this->messageManager->addErrorMessage($error);
                    if ($this->scopeConfig->getValue('webforms/general/store_temp_submission_data',
                        ScopeInterface::SCOPE_STORE)) {

                        /** @noinspection PhpUndefinedMethodInspection */
                        $this->getCustomerSession()->setData('webform_result_tmp_' . $form->getId(), $postData);
                    }
                }
                $resultData['success'] = false;
                $resultData['errors']  = $errors;
                return $resultData;
            }

            /** @noinspection PhpUndefinedMethodInspection */
            $this->getCustomerSession()->setData('webform_result_tmp_' . $form->getId(), false);
            foreach ($result->getFieldsToFieldsets() as $fieldset) {

                /** @var FieldInterface $field */
                foreach ($fieldset['fields'] as $field) {
                    $field->preparePostData($postData, $config, $result, $this->coreConfigHelper->isAdmin());
                }
            }

            $this->setPostResultModelData($form, $result, $postData, $isNewResult);
            $this->resultRepository->save($result);

            foreach ($result->getFieldsToFieldsets() as $fieldset) {

                /** @var FieldInterface $field */
                foreach ($fieldset['fields'] as $field) {
                    $field->processPostResult($result);
                }
            }

            try {
                $this->eventManager->dispatch('webforms_result_submit', ['result' => $result]);
            } catch (NoSuchEntityException $e) {
                $this->logger->error('WebForms event webforms_result_submit: ' . $e->getMessage());
            }

            // process new result
            if ($isNewResult) {
                if (!$isNeedNotification) {
                    try {
                        $newResult = $this->resultRepository->getById($result->getId());
                    } catch (NoSuchEntityException $e) {
                        $newResult = $result;
                    }

                    // send admin notification
                    if ($form->getIsAdminNotificationEnabled()) {
                        $this->adminNotification->sendEmail($newResult);
                    }

                    // send customer notification
                    if ($form->getIsCustomerNotificationEnabled()) {
                        $this->customerNotification->sendEmail($newResult);
                    }

                    // send contact notification
                    foreach ($result->getFieldsToFieldsets() as $fieldset) {

                        foreach ($fieldset['fields'] as $field) {
                            if ($field instanceof ContactInterface)
                                $field->sendContactNotification($newResult);
                        }
                    }

                }

                // process new result data per field
                foreach ($result->getFieldsToFieldsets() as $fieldset) {

                    /** @var FieldInterface|AbstractField $field */
                    foreach ($fieldset['fields'] as $field) {
                        $field->processNewResult($result);
                    }
                }
            }

            if ($form->getIsSurvey()) {
                $this->surveyHelper->setCookie($form->getId(), $result->getId());
            }
            $resultData['success'] = true;
            $resultData['model']   = $result;

            if (!$this->coreConfigHelper->isAdmin()) {
                if ($form->getIsSubmissionsNotStored()) {
                    $this->resultRepository->delete($result);
                }

            }

            return $resultData;
        } catch (LocalizedException $e) {
            $this->messageManager->addErrorMessage($e->getMessage());
            $resultData['success']  = false;
            $resultData['errors'][] = $e->getMessage();
            return $resultData;
        }
    }

    /**
     * TODO: comment
     *
     * @param FormInterface $form
     * @param array $config
     * @return mixed
     */
    public function getPost(FormInterface $form, array $config)
    {
        $postData        = $this->request->getParams();
        $emptyFieldArray = false;
        if (!empty($config['prefix'])) {
            $postData = $this->request->getParam($config['prefix']);
        }
        if (empty($postData['field'])) {
            $postData['field'] = [];
            $emptyFieldArray   = true;
        }
        $postData['logic_visibility'] = [];

        // fill fields data
        $fields_to_fieldsets = $form->getFieldsToFieldsets();
        $logic_rules         = $form->getLogic(false);
        foreach ($fields_to_fieldsets as $fieldsetId => $fieldset) {
            $target_fieldset     = [
                "id"               => "fieldset_" . $fieldsetId,
                "logic_visibility" => $fieldset['logic_visibility'],
            ];
            $fieldset_visibility = $form->getTargetVisibility($target_fieldset, $logic_rules, $postData['field']);

            /** @var FieldInterface $field */
            foreach ($fieldset['fields'] as $field) {

                // check visibility
                $target_field     = [
                    "id"               => 'field_' . $field->getId(),
                    'logic_visibility' => $field->getData('logic_visibility'),
                ];
                $field_visibility = $form->getTargetVisibility($target_field, $logic_rules, $postData['field']);
                if (!$fieldset_visibility) {
                    $field_visibility = false;
                }
                $field->setData('visible', $field_visibility);

                $postData['field'][$field->getId()]            = $field->getPostValue($postData, $config, $field_visibility, $emptyFieldArray);
                $postData['logic_visibility'][$field->getId()] = $field_visibility;
            }
        }
        return $postData;
    }

    /**
     * TODO: comment
     *
     * @param FormInterface $form
     * @param array $postData
     * @param array $config
     * @return array
     * @throws NoSuchEntityException
     */
    public function validatePostResult(FormInterface $form, array $postData, array $config = []): array
    {
        $errors = [];

        // check access settings
        $errors = array_merge($errors, $this->validateAccess($form, $postData, $config));

        // validate result permissions
        $errors = array_merge($errors, $this->validateResultPermissions($form, $postData, $config));

        // check custom validation
        $errors = array_merge($errors, $this->validateFields($form, $postData, $config));

        // check captcha
        if (empty($errors)) {
            $errors = $this->validateCaptcha($form, $postData, $config);
        }

        return $errors;
    }

    /**
     * @param FormInterface $form
     * @param array $postData
     * @param array $config
     * @return array
     */
    public function validateAccess(FormInterface $form, array $postData, array $config = []): array
    {
        $errors = [];
        if (!$form->canAccess()) {
            $errors[] = __('You don\'t have enough permissions to access this content. Please login.');
        }
        return $errors;
    }

    /**
     * @param FormInterface $form
     * @param array $postData
     * @param array $config
     * @return array
     * @throws NoSuchEntityException
     */
    public function validateResultPermissions(FormInterface $form, array $postData, array $config = []): array
    {
        $errors    = [];
        $result_id = empty($postData[ResultInterface::ID]) ? false : $postData[ResultInterface::ID];
        if (!$this->coreConfigHelper->isAdmin() && $result_id) {
            $customer      = $this->getCustomerSession()->getCustomer();
            $_result       = $this->resultRepository->getById($result_id);
            $accessAllowed = ResultAction::ALLOWED;
            $access        = new DataObject([$accessAllowed => false]);

            if ($_result->getCustomerId() == $customer->getId()) {
                $access->setData($accessAllowed, true);
            }

            $this->eventManager->dispatch('webforms_controller_result_access',
                ['access' => $access, 'result' => $_result]);

            if (!in_array(Permission::EDIT, $form->getCustomerResultPermissionsByResult($_result))) {
                $access->setData($accessAllowed, false);
            }

            if (!$access->getData($accessAllowed)) {
                $errors[] = __('Access denied.');
            }
        }
        return $errors;
    }

    /**
     * @param FormInterface $form
     * @param array $postData
     * @param array $config
     * @return array
     */
    public function validateFields(FormInterface $form, array $postData, array $config = []): array
    {
        $errors                                            = [];
        $logicRules                                        = $form->getLogic();
        $fields_to_fieldsets                               = $form->_getFieldsToFieldsets();
        $fields_to_fieldsets['hidden']['fields']           = $form->_getHidden();
        $fields_to_fieldsets['hidden']['logic_visibility'] = true;
        foreach ($fields_to_fieldsets as $fieldset_id => $fieldset) {

            /** @var FieldInterface|AbstractField $field */
            foreach ($fieldset['fields'] as $field) {

                // get logic visibility
                $target_field    = [
                    'id'               => 'field_' . $field->getId(),
                    'logic_visibility' => $field->getData('logic_visibility'),
                ];
                $targetFieldset  = [
                    'id'               => 'fieldset_' . $fieldset_id,
                    'logic_visibility' => $fieldset['logic_visibility'],
                ];
                $logicVisibility = $form->getTargetVisibility($target_field, $logicRules, $postData['field']) &&
                    $form->getTargetVisibility($targetFieldset, $logicRules, $postData['field']);

                $errors = array_merge($errors,
                    $field->getPostErrors($postData, $logicVisibility, $config));
            }
        }
        return $errors;
    }

    /**
     * @param FormInterface $form
     * @param array $postData
     * @param array $config
     * @return array
     * @throws NoSuchEntityException
     */
    public function validateCaptcha(FormInterface $form, array $postData, array $config = []): array
    {
        $errors = [];
        if (!$this->getCustomerSession()->getData('captcha_verified') && $form->useCaptcha()) {
            $captcha = $form->getCaptcha();
            $token = $this->request->getParam('captcha_token') ?: $this->request->getParam($captcha->getResponseName());
            if ($token) {
                $verify = $captcha->verify($token);
                if (!$verify) {
                    $errors[] = __($captcha->getValidationFailureMessage());
                } else {
                    $this->getCustomerSession()->setData('captcha_verified', true);
                }
            } else {
                $errors[] = __($captcha->getTechnicalFailureMessage());
            }
        }
        return $errors;
    }

    /**
     * @param FormInterface $form
     * @param ResultInterface|Result $result
     * @param array $postData
     * @param bool $isNewResult
     * @throws NoSuchEntityException
     */
    public function setPostResultModelData(FormInterface $form, ResultInterface &$result, array $postData, bool $isNewResult)
    {
        if ($isNewResult) {
            $status = $form->getIsApprovalControlsEnabled() ? ApprovalStatus::STATUS_PENDING : ApprovalStatus::STATUS_APPROVED;
            $result->setApproved($status);
            $submittedFrom = isset($postData[ResultInterface::SUBMITTED_FROM]) ? json_decode($postData[ResultInterface::SUBMITTED_FROM], true) : [];
            $referrer      = $postData[ResultInterface::REFERRER_PAGE] ?? '';
            $result->setSubmittedFrom($submittedFrom);
            $result->setReferrerPage($referrer);
        }
        $customerId = (int)$this->getCustomerSession()->getCustomerId();
        if ($this->isCustomerIdFromPost() && isset($postData['customer_id'])) {
            $customerId = (int)$postData['customer_id'];
        }

        $result->setData('field', $postData['field'])
            ->setFormId($form->getId())
            ->setStoreId($this->storeManager->getStore()->getId())
            ->setCustomerId($customerId);

        if ($isNewResult && $this->configHelper->getCollectCustomerIp($this->storeManager->getStore()->getWebsiteId())) {
            $result->setCustomerIp($this->networkHelper->getRealIp());
        }

        $result->setForm($form);
    }

    /**
     * @return bool
     */
    public function isCustomerIdFromPost(): bool
    {
        return $this->customerIdFromPost;
    }

    /**
     * @param bool $customerIdFromPost
     * @return PostHelper
     */
    public function setCustomerIdFromPost(bool $customerIdFromPost): PostHelper
    {
        $this->customerIdFromPost = $customerIdFromPost;
        return $this;
    }

    /**
     * @return RequestInterface
     */
    public function getRequest(): RequestInterface
    {
        return $this->request;
    }

    /**
     * @param FormInterface $form
     * @param array $config
     * @return array
     * @throws NoSuchEntityException
     */
    public function getReviewData(FormInterface $form, array $config = []): array
    {
        $resultData = [
            'success' => false,
            'errors'  => [],
            'model'   => false,
        ];
        $postData           = $this->getPost($form, $config);
        unset($postData[ResultInterface::ID]);
        $result = $this->resultFactory->create()->setFormId($form->getId());
        $result->setIsNeedNotification(false);
        $result->setFieldsToFieldsets($form->_getFieldsToFieldsets());
        if (empty($postData['field'])) {
            $postData['field'] = [];
        }
        $errors = $this->validatePostResult($form, $postData, $config);
        $validate = new DataObject();
        $validate->setData('errors', $errors);
        $this->eventManager->dispatch('webforms_validate_post_result', ['form' => $form, 'postData' => $postData, 'validate' => $validate]);
        $errors = $validate->getData('errors');
        if (count($errors)) {
            $resultData['success'] = false;
            $resultData['errors']  = $errors;
            return $resultData;
        }
        foreach ($result->getFieldsToFieldsets() as $fieldset) {

            /** @var FieldInterface $field */
            foreach ($fieldset['fields'] as $field) {
                $field->preparePostData($postData, $config, $result, $this->coreConfigHelper->isAdmin());
            }
        }
        $this->setPostResultModelData($form, $result, $postData, true);
        if (is_array($result->getData('field'))) {
            foreach ($result->getData('field') as $id => $value) {
                $result->setData("field_$id", $value);
            }
        }
        $resultData['model'] = $result;
        $resultData['success'] = true;
        return $resultData;
    }

    /**
     * @return Session
     **/
    private function getCustomerSession(): Session
    {
        if ($this->customerSession === null) {
            $this->customerSession = $this->customerSessionFactory->create();
        }

        return $this->customerSession;
    }
}
