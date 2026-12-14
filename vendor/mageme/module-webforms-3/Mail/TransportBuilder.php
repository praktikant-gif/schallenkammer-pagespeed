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

namespace MageMe\WebForms\Mail;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Mail\MessageInterface;

/**
 * The following class provides the ability to attach files to email notifications
 * Universal version compatible with Magento 2.3.5 to 2.4.8
 */
class TransportBuilder extends \Magento\Framework\Mail\Template\TransportBuilder
{
    const ATTACHMENT_BODY = 'attachment_body';
    const ATTACHMENT_TYPE = 'attachment_type';
    const ATTACHMENT_DISPOSITION = 'attachment_disposition';
    const ATTACHMENT_ENCODING = 'attachment_encoding';
    const ATTACHMENT_FILENAME = 'attachment_filename';
    const ATTACHMENT_ID = 'attachment_id';

    /**
     * Flag to check if using Symfony mailer
     * @var bool
     */
    protected $isSymfonyMailer = false;

    /**
     * container for attachments
     * @var array
     */
    protected $parts = [];

    /**
     * @return bool
     */
    protected function detectSymfonyMailer(): bool
    {
        $objectManager = \Magento\Framework\App\ObjectManager::getInstance();
        $productMetadata = $objectManager->get(\Magento\Framework\App\ProductMetadataInterface::class);
        $version = $productMetadata->getVersion();

        // Magento 2.4.8+ definitely uses Symfony mailer
        return version_compare($version, '2.4.8', '>=');
    }

    /**
     * @param $subject
     * @return string
     */
    protected function encodedFileName($subject): string
    {
        return sprintf('=?utf-8?B?%s?=', base64_encode((string)$subject));
    }

    /**
     * @param $parts
     * @return $this
     */
    public function setParts($parts): TransportBuilder
    {
        $this->parts = $parts;
        return $this;
    }

    /**
     * Create attachment for both Symfony and Laminas
     *
     * @param string $body
     * @param string $mimeType
     * @param string $disposition
     * @param string $encoding
     * @param string|null $filename
     * @param string|null $id
     * @return $this
     */
    public function createAttachment(
        string $body,
        string $mimeType = 'application/octet-stream',
        string $disposition = 'attachment',
        string $encoding = 'base64',
        ?string $filename = null,
        ?string $id = null
    ): TransportBuilder
    {
        $this->isSymfonyMailer = $this->detectSymfonyMailer();
        $this->parts[] = $this->prepareAttachmentPart($body, $mimeType, $disposition, $encoding, $filename, $id);
        return $this;
    }

    /**
     * @param string $body
     * @param string $mimeType
     * @param string $disposition
     * @param string $encoding
     * @param string|null $filename
     * @param string|null $id
     * @return mixed
     */
    public function prepareAttachmentPart(
        string $body,
        string $mimeType = 'application/octet-stream',
        string $disposition = 'attachment',
        string $encoding = 'base64',
        ?string $filename = null,
        ?string $id = null
    )
    {
        if ($this->isSymfonyMailer) {
            // Symfony way - for Magento 2.4.x
            $dataPart = new \Symfony\Component\Mime\Part\DataPart(
                $body,
                $filename,
                $mimeType,
                $encoding
            );
            $dataPart->setDisposition($disposition);
            if ($id) $dataPart->setContentId($id);
            return $dataPart;
        } else {
            // Laminas way - for Magento 2.3.x
            $mime = new \Laminas\Mime\Mime();
            $attachment = new \Laminas\Mime\Part($body);
            $attachment->type = $mimeType;
            $attachment->disposition = $disposition;
            $attachment->encoding = $encoding;
            $attachment->filename = $filename;
            if ($id) {
                $attachment->id = $id;
            }
            return $attachment;
        }
    }

    /**
     * @return $this
     * @throws LocalizedException
     */
    protected function prepareMessage(): TransportBuilder
    {
        parent::prepareMessage();

        // Add file attachments to the message
        if (count($this->parts)) {
            $message = $this->getMessage();

            if ($this->isSymfonyMailer) {
                // Symfony approach for Magento 2.4.x
                if (method_exists($message, 'getEmailMessage')) {
                    // Magento 2.4.4+ approach
                    $emailMessage = $message->getEmailMessage();
                    foreach ($this->parts as $part) {
                        $emailMessage->attach($part);
                    }
                } else {
                    // Fallback for older Magento 2.4.x versions
                    try {
                        $reflection = new \ReflectionClass($message);
                        $symfonyMessageProperty = $reflection->getProperty('symfonyMessage');
                        $symfonyMessageProperty->setAccessible(true);
                        $symfonyMessage = $symfonyMessageProperty->getValue($message);

                        $body = $symfonyMessage->getBody();

                        if ($body instanceof \Symfony\Component\Mime\Part\Multipart\MixedPart) {
                            $existingParts = $body->getParts();
                            $allParts = array_merge($existingParts, $this->parts);
                            $newBody = new \Symfony\Component\Mime\Part\Multipart\MixedPart(...$allParts);
                        } else {
                            $newBody = new \Symfony\Component\Mime\Part\Multipart\MixedPart($body, ...$this->parts);
                        }

                        $symfonyMessage->setBody($newBody);
                    } catch (\Exception $e) {
                        // In case of reflection failure, fall back to Laminas method as last resort
                        $this->fallbackToLaminas($message);
                    }
                }
            } else {
                // Laminas approach for Magento 2.3.x
                $this->fallbackToLaminas($message);
            }
        }
        return $this;
    }

    /**
     * Fallback to Laminas implementation
     *
     * @param MessageInterface $message
     * @return void
     */
    protected function fallbackToLaminas($message)
    {
        try {
            $mimeMessage = new \Laminas\Mime\Message();

            // Try to get existing parts if possible
            $bodyParts = [];
            if (method_exists($message, 'getMessageBody')) {
                $messageBody = $message->getMessageBody();
                if (method_exists($messageBody, 'getParts')) {
                    $bodyParts = $messageBody->getParts();
                }
            }

            $mimeMessage->setParts(array_merge($bodyParts, $this->parts));
            $message->setBody($mimeMessage);
        } catch (\Exception $e) {
            // Last fallback in case everything else fails
            // This will at least let the email send without attachments
        }
    }

    /**
     * @return MessageInterface
     */
    public function getMessage()
    {
        return $this->message;
    }
}
