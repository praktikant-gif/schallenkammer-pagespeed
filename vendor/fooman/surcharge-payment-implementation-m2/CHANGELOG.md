# Change Log

## [107.6.0] - 2025-12-11
### Added
- Integrate with Fooman_SurchargeShipping to restrict Payment Surcharges by shipping method

## [107.5.0] - 2025-11-10
### Added
- Support amount preview in Hyvä checkout (requires customisation in method-list.phtml)
### Changed
- Lowest supported versions are now Magento 2.4.4-p13 and php 8.1 - use previous versions for older Magento versions

## [107.4.2] - 2025-03-13
### Added
- Support for Php 8.4

## [107.4.1] - 2024-03-24
### Added
- Support for Php 8.3

## [107.4.0] - 2023-12-19
### Added
- Include latest Surcharge Core to support Hyvä Checkout
### Changed
- Updated to the latest Magento Coding Standard

## [107.3.0] - 2023-03-03
### Added
- Support for Php 8.2

## [107.2.0] - 2023-01-15
### Added
- Hyvä Support - ensure surcharges are displayed on cart page
### Fixed
- Allow label to be translated
- Admin input for surcharges now follows tax setting of the surcharge
### Changed
- Fallback to default customer addresses when no address has been selected for quote yet

## [107.1.4] - 2022-03-12
### Changed
- Dropped support for Magento 2.2.x

## [107.1.3] - 2022-01-18
### Fixed
- Fall back to unadjusted payment method title if preview calculation is not possible

## [107.1.2] - 2021-09-02
### Fixed
- Improve preview for multiple applicable surcharges

## [107.1.1] - 2021-08-02
### Fixed
- We can't rely on SalesRule triggered payment refresh

## [107.1.0] - 2021-07-29
### Added
- Ability to preview calculated cost of payment surcharge

## [107.0.0] - 2021-05-06
### Changed
- Minimum supported Magento version is now 2.3.x for earlier versions use previous releases
### Fixed
- Payment Method ajax request gets triggered too often
changed payment refresh javascript files

## [106.1.3] - 2021-02-04
### Added
- Compatibility with Magento 2.4.2

## [106.1.2] - 2020-10-15
### Added
- Compatibility with Magento 2.4.1

## [106.1.1] - 2020-08-27
### Changed
- Prepare release of MFTF tests as separate package

## [106.1.0] - 2020-07-29
### Added
- Compatibility with Magento 2.4.0
- Support for Php 7.4

## [106.0.3] - 2020-04-27
### Fixed
- Empty string should not be translatable
- Test compatibility with Magento 2.3.5 and Paypal updates

## [106.0.2] - 2020-01-06
### Changed
- Improve detection of Paypal Express Checkout

## [106.0.1] - 2019-10-07
### Added
- Support for Php 7.3
### Fixed
- Stabilised a functional test

## [106.0.0] - 2019-09-27
### Added
- Surcharge calculation for multi-address checkouts
Method parameter added to Model\PaymentType::calculate()
### Fixed
- Some payment methods pollute the payment config
- Don't refresh payments if new method is not given
- Improve handling of additional payment data by re-using the knockout context

## [105.0.2] - 2019-05-01
### Changed
- Functional testing tweaks

## [105.0.1] - 2019-04-29
### Fixed
- Force reload on payment method change during admin order creation

## [105.0.0] - 2019-04-28
### Fixed
- Don't use core payment method list as it's output has been unreliable
Constructor change in Block\PaymentTab
- Surcharge preview, CheckoutAgreements error message has changed

## [104.0.1] - 2019-03-28
### Added
- Initial MFTF acceptance test

## [104.0.0] - 2019-03-10
### Added
- Ability to enter Surcharge Amounts tax inclusively
### Fixed
- Do not run validation in preview mode for Purchase Order payment method
### Changed
- split refresh of totals into a 2-step process to improve integration with OneStepCheckout

## [103.0.18] - 2018-12-20
### Added
- Ability to restrict surcharges by country/region

## [103.0.17] - 2018-12-01
### Added
- Support for Magento 2.3

## [103.0.16] - 2018-11-09
### Fixed
- Include latest Surcharge Core: Factor out tax compensation amount when calculating subtotal
- Include latest Fooman Totals: Re-instate tax extension attributes on quote load

## [103.0.15] - 2018-11-07
### Changed
- Make Paypal an optional dependency
- Include latest Surcharge Core and Fooman Totals with alternative approach to adding totals on quote loading

## [103.0.14] - 2018-10-04
### Fixed
- Include Latest Surcharge Core to handle payment methods that create an invoice before saving the order object
### Added
- Extra integration test for immediate invoice creation

## [103.0.13] - 2018-07-17
### Fixed
- Include Totals Fix: Trigger total collect on extension attributes on cart load to cater for split checkouts

## [103.0.12] - 2018-07-03
### Fixed
- Include Surcharge Core Fix: Remove surcharges from other store views when switching stores in a multi-store environment
### Changed
- Load payment refresh Javascript on Amasty Checkout

## [103.0.11] - 2018-06-16
### Added
- Compatibility with Ideal (TIG Buckaroo) payment method, prevents "Please select a issuer from the list" validation message showing up when switching payment methods

## [103.0.10] - 2018-06-15
### Fixed
- Ensure surcharges are always reset directly in the database

## [103.0.9] - 2018-06-14
### Fixed
- Add workaround for Magento not displaying all grouped payment methods (#13460)

## [103.0.8] - 2018-05-15
### Changed
- Code Style Improvement: Use class constants
### Fixed
- Include Surcharge Core Fix: Avoid using subtotal with discounts as older versions of Magento incorrectly update it

## [103.0.7] - 2018-04-05
### Fixed
- Updated to include latest Surcharge Core 7.0.2+ providing fixes for configurable Surcharges when creating a refund 

## [103.0.6] - 2018-03-13
### Fixed
- Group Selector on older Magento versions

## [103.0.5] - 2018-03-06
### Fixed
- Group Config can sometimes already be an array

## [103.0.4] - 2018-03-06
### Added
- Ability to restrict surcharges based on min/max amount and groups

## [103.0.3] - 2018-02-13
### Added
- Workaround for Magento missing tax amounts on invoices/creditmemos that are not last

## [103.0.2] - 2018-02-07
### Changed
- Extended Test Coverage

## [103.0.1] - 2018-01-25
### Fixed
- Improved handling of terms and conditions
### Added
- Workaround for Aheadworks OneStepCheckout

## [103.0.0] - 2018-01-22
### Changed
- Package name renamed to fooman/surcharge-payment-implementation-m2, installation should be via metapackage fooman/surcharge-payment-m2
- Increased version number by 100 to differentiate from metapackage

## [2.2.0] - 2017-10-24
### Added
- Increase extensibility

## [2.1.1] - 2017-10-12
### Changed
- Updated to include latest Surcharge Core 4.0.2+

## [2.1.0] - 2017-09-18
### Added
- Support for PHP 7.1
- Support for Magento 2.2.0

## [2.0.3] - 2017-08-09
### Fixed
- Functional tests adapted to customisable descriptions

## [2.0.2] - 2017-08-04
### Changed
- Updated to include latest Surcharge Core 3.0.0+

## [2.0.1] - 2017-07-12
### Fixed
- Custom Label
### Changed
- Added explicit php version compatibility

## [2.0.0] - 2017-06-14
### Changed
- Totals calculation has moved into Surcharge Core

## [1.0.4] - 2017-05-09
### Changed
- More wording changes
### Fixed
- Updated to include latest Surcharge Core 1.0.8+

## [1.0.3] - 2017-04-26
### Changed
- Wording of setting

## [1.0.2] - 2017-04-25
### Changed
- Updated some terms in the admin
- Updated to latest Surcharge Core
### Added
- Rounding for Surcharge calculation

## [1.0.1] - 2017-01-23
### Fixed
- Reset Totals on Selection Change

## [1.0.0] - 2017-01-23
### Added
- First Release
