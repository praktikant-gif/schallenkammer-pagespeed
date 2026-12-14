<?php

namespace Magecomp\Hcaptcha\Plugin;

use \Magento\Framework\View\Asset\Minification;

class ExcludeFromMinification
{
    public function aroundGetExcludes(Minification $subject, callable $proceed, $contentType)
    {
        $result = $proceed($contentType);
        if ($contentType !== 'js') {
            return $result;
        }
        $result[] = 'https://hcaptcha.com/1/api.js';
        return $result;
    }
}
