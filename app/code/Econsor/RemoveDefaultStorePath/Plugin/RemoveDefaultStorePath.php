<?php

namespace Econsor\RemoveDefaultStorePath\Plugin;

class RemoveDefaultStorePath
{
    public function afterIsUseStoreInUrl(\Magento\Store\Model\Store $subject, $resultIsUseInUrl)
    {
        if ($subject->getCode()==='default')
        {
            $resultIsUseInUrl = false;
            return $resultIsUseInUrl && 'default';
        }
        if ($subject->getCode()==='en')
        {
            $resultIsUseInUrl = true;
            return $resultIsUseInUrl && 'en';
        }
        else
        {
            $resultIsUseInUrl = true;
            if(!$subject->getCode() ==='admin') {
                return $resultIsUseInUrl && $subject->getCode() . '/';
            } else {
                $resultIsUseInUrl = false;
                return $resultIsUseInUrl && $subject::ADMIN_CODE;
            }
        }
    }
}