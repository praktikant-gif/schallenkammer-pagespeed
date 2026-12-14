<?php

namespace Swissup\Orderattachment\Helper;

use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\LocalizedException;
use Swissup\Orderattachment\Model\Attachment as AttachmentModel;

class Attachment extends \Magento\Framework\App\Helper\AbstractHelper
{
    private \Swissup\Orderattachment\Model\Upload $uploadModel;

    private \Magento\Store\Model\StoreManagerInterface $storeManager;

    private \Magento\Framework\Math\Random $random;

    private \Magento\Framework\Stdlib\DateTime\DateTime $dateTime;

    private \Swissup\Orderattachment\Model\AttachmentFactory $attachmentFactory;

    private \Magento\Framework\Filesystem $fileSystem;

    private \Magento\Framework\Escaper $escaper;

    public function __construct(
        \Magento\Framework\App\Helper\Context $context,
        \Swissup\Orderattachment\Model\Upload $uploadModel,
        \Magento\Store\Model\StoreManagerInterface $storeManager,
        \Magento\Framework\Math\Random $random,
        \Magento\Framework\Stdlib\DateTime\DateTime $dateTime,
        \Swissup\Orderattachment\Model\AttachmentFactory $attachmentFactory,
        \Magento\Framework\Filesystem $fileSystem,
        \Magento\Framework\Escaper $escaper
    ) {
        parent::__construct($context);
        $this->uploadModel = $uploadModel;
        $this->storeManager = $storeManager;
        $this->random = $random;
        $this->dateTime = $dateTime;
        $this->attachmentFactory = $attachmentFactory;
        $this->fileSystem = $fileSystem;
        $this->escaper = $escaper;
    }

    public function createAttachment(): AttachmentModel
    {
        return $this->attachmentFactory->create()
            ->setComment('')
            ->setHash($this->random->getRandomString(32));
    }

    public function loadAttachment($id, $hash): AttachmentModel
    {
        $attachment = $this->attachmentFactory->create()->load($id);

        if (!$attachment->getId()) {
            throw new LocalizedException(__("Can't find attachment."));
        }

        if ($attachment->getHash() !== $hash) {
            throw new LocalizedException(__("Invalid hash parameter."));
        }

        return $attachment;
    }

    public function uploadAttachment(AttachmentModel $attachment): array
    {
        try {
            $result = $this->uploadModel->uploadFileAndGetInfo($attachment->getUploadData());

            unset($result['tmp_name']);
            unset($result['path']);
            $result['success'] = true;
            $result['url'] = $this->storeManager->getStore()->getBaseUrl()
                . 'var/orderattachment/' . $result['file'];

            $date = $this->dateTime->gmtDate('Y-m-d H:i:s');

            $attachment->setPath($result['file'])
                ->setType($result['type'])
                ->setUploadedAt($date)
                ->setModifiedAt($date)
                ->save();

            $preview = $this->_getUrl(
                'orderattachment/attachment/preview',
                [
                    'attachment' => $attachment->getId(),
                    'hash' => $attachment->getHash()
                ]
            );
            $download = $this->_getUrl(
                'orderattachment/attachment/preview',
                [
                    'attachment' => $attachment->getId(),
                    'hash' => $attachment->getHash(),
                    'download' => 1
                ]
            );
            $result['preview'] = $preview;
            $result['download'] = $download;
            $result['attachment_id'] = $attachment->getId();
            $result['hash'] = $attachment->getHash();
            $result['comment'] = '';
        } catch (\Exception $e) {
            $result = [
                'success' => false,
                'error' => __("We can't upload the file right now."),
                'errorcode' => $e->getCode()
            ];
        }

        return $result;
    }

    public function deleteAttachment(AttachmentModel $attachment): array
    {
        $result = [];

        try {
            $varDirectory = $this->fileSystem
                ->getDirectoryRead(DirectoryList::VAR_DIR)
                ->getAbsolutePath('orderattachment');

            $attachFile = $varDirectory . '/' . $attachment->getPath();
            if (file_exists($attachFile)) {
                unlink($attachFile);
            }

            $attachment->delete();

            $result = ['success' => true];
        } catch (\Exception $e) {
            $result = [
                'success' => false,
                'error' => $e->getMessage(),
                'errorcode' => $e->getCode()
            ];
        }

        return $result;
    }

    public function updateAttachment(AttachmentModel $attachment): array
    {
        $result = [];

        try {
            $attachment
                ->setModifiedAt($this->dateTime->gmtDate('Y-m-d H:i:s'))
                ->save();
            $result = ['success' => true];
        } catch (\Exception $e) {
            $result = [
                'success' => false,
                'error' => $e->getMessage(),
                'errorcode' => $e->getCode()
            ];
        }

        return $result;
    }

    /**
     * Preview attachment
     * @param \Magento\Framework\App\Request\Http $request
     * @param \Magento\Framework\Controller\Result\Raw $response
     */
    public function previewAttachment($request, $response)
    {
        $result = [];
        $attachmentId = $request->getParam('attachment');
        $hash = $request->getParam('hash');
        $download = $request->getParam('download');

        if (!$attachmentId || !$hash) {
            $result = ['success' => false, 'error' => __('Invalid Request Params')];
            $response->setHeader('Content-type', 'text/plain')
                ->setContents(json_encode($result));

            return $response;
        }

        try {
            $attachment = $this->attachmentFactory->create()->load($attachmentId);

            if (!$attachment->getId()) {
                $result = ['success' => false, 'error' => __('Can\'t find a attachment to preview.')];
                $response->setHeader('Content-type', 'text/plain')
                    ->setContents(json_encode($result));

                return $response;
            }

            if ($hash !== $attachment->getHash()) {
                $result = ['success' => false, 'error' => __('Invalid Hash Params')];
                $response->setHeader('Content-type', 'text/plain')
                    ->setContents(json_encode($result));

                return $response;
            }

            $varDirectory = $this->fileSystem
                ->getDirectoryRead(DirectoryList::VAR_DIR)
                ->getAbsolutePath('orderattachment');
            $attachmentFile = $varDirectory . '/' . $attachment->getPath();

            $attachmentType = explode('/', $attachment->getType());
            $handle = fopen($attachmentFile, 'r');
            if ($download) {
                $response
                    ->setHeader('Content-Type', 'application/octet-stream', true)
                    // disable cache to fix serialize error in FPC
                    // @see \Magento\Framework\App\PageCache\Kernel::process
                    ->setHeader('Cache-Control', 'public, must-revalidate, max-age=0')
                    ->setHeader(
                        'Content-Disposition',
                        'attachment; filename="' . basename($attachmentFile) . '"',
                        true
                    );
            } else {
                $response->setHeader('Content-Type', $attachment->getType(), true);
            }
            $response->setContents(fread($handle, filesize($attachmentFile)));
            fclose($handle);
        } catch (\Exception $e) {
            $result = ['success' => false, 'error' => $e->getMessage(), 'errorcode' => $e->getCode()];
            $response->setHeader('Content-type', 'text/plain');
            $response->setContents(json_encode($result));
        }

        return $response;
    }

    /**
     * Load order attachments by order id or by quote id
     * @param  int $entityId
     * @param  bool $byOrder load by order or by quote
     * @return array
     */
    public function getOrderAttachments($entityId, $byOrder = true)
    {
        $attachmentModel = $this->attachmentFactory->create();
        if ($byOrder) {
            $attachments = $attachmentModel->getOrderAttachments($entityId);
        } else {
            $attachments = $attachmentModel->getAttachmentsByQuote($entityId);
        }

        return $this->prepareAttachments($attachments);
    }

    public function getAttachmentsByOrderAndQuote($order)
    {
        return $this->prepareAttachments(
            $this->attachmentFactory->create()->getAttachmentsByOrderAndQuote($order)
        );
    }

    protected function prepareAttachments($attachments)
    {
        foreach ($attachments as &$attachment) {
            $download = $this->_urlBuilder->getUrl(
                'orderattachment/attachment/preview',
                [
                    'attachment' => $attachment['attachment_id'],
                    'hash' => $attachment['hash'],
                    'download' => 1
                ]
            );
            $attachment['path'] = basename($attachment['path']);
            $attachment['download'] = $download;
            $attachment['comment'] = $this->escaper->escapeHtml($attachment['comment']);
            $attachment['preview'] = $this->_urlBuilder->getUrl(
                'orderattachment/attachment/preview',
                [
                    'attachment' => $attachment['attachment_id'],
                    'hash' => $attachment['hash']
                ]
            );
        }

        return $attachments;
    }
}
