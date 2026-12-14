<?php

namespace CleverReach\CleverReachIntegration\Services\BusinessLogic\Forms;

use DOMDocument;
use DOMElement;

/**
 * Class ContentTransformer
 *
 * @package CleverReach\CleverReachIntegration\Services\BusinessLogic\Forms
 */
class ContentTransformer
{
    /**
     * @param string $formContent
     *
     * @return false|string|string[]
     */
    public static function transform(string $formContent)
    {
        if (empty($formContent)) {
            return $formContent;
        }

        $dom = new DOMDocument();
        $dom->encoding = 'utf-8';

        $errors = libxml_use_internal_errors(true);
        $dom->loadHTML(mb_convert_encoding($formContent, 'ISO-8859-1', 'UTF-8'));
        libxml_use_internal_errors($errors);

        self::transformButtons($dom);
        /** @var string $newHtml */
        $newHtml = $dom->saveHTML();
        $newHtml = str_replace(['<br>', 'badge '], '', $newHtml);

        return $newHtml;
    }

    /**
     * Appends shopify specific classes to buttons in form html.
     *
     * @param DOMDocument $dom
     */
    protected static function transformButtons(DOMDocument $dom): void
    {
        $buttons = $dom->getElementsByTagName('button');
        foreach ($buttons as $button) {
            /** @var DOMElement $button */
            $classList = $button->getAttribute('class');
            $classList .= ' btn is--primary';
            $button->setAttribute('class', $classList);
        }
    }
}
