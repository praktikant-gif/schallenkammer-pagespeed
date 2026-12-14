# AddressValidation

AddressValidation - is a Magento module that validates shipping address during
checkout using USPS address verification service.

## Installation

### For clients

There are several ways to install extension for clients:

 1. If you've bought the product at Magento's Marketplace - use
    [Marketplace installation instructions](https://docs.magento.com/marketplace/user_guide/buyers/install-extension.html)
 2. Otherwise, you have two options:
    - Install the sources directly from [our repository](https://docs.swissuplabs.com/m2/extensions/address-validation/installation/composer/) - **recommended**
    - Download archive and use [manual installation](https://docs.swissuplabs.com/m2/extensions/address-validation/installation/manual/)

### For developers

Use this approach if you have access to our private repositories!

```bash
composer require swissup/module-address-validation:dev-master --prefer-source
bin/magento setup:upgrade
```
