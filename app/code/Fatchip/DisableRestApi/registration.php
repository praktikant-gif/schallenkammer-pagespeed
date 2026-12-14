<?php
/**
 * Fatchip_DisableRestApi
 *
 * Deaktiviert die Magento REST API, indem RequestValidator::validate()
 * per Plugin abgefangen und eine WebapiException geworfen wird, bevor
 * irgendein Request-Handling stattfindet.
 */

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(
    ComponentRegistrar::MODULE,
    'Fatchip_DisableRestApi',
    __DIR__
);
