# Change Log

## [105.7.0] - 2025-11-09
### Changed
- Lowest supported versions are now Magento 2.4.4-p13 and php 8.1 - use previous versions for older Magento versions

## [105.6.1] - 2025-04-10
### Changed
- Updated test for new email testing infrastructure (mailpit)

## [105.6.0] - 2025-03-13
### Added
- Support for Php 8.4

## [105.5.0] - 2024-03-22
### Added
- Support for Php 8.3
### Changed
- Code style updates for newer Magento Coding Standard

## [105.4.0] - 2024-01-23
### Added
- Include latest Surcharge Core to support Hyvä Checkout

## [105.3.0] - 2023-03-05
### Added
- Support for Php 8.2

## [105.2.0] - 2023-01-16
### Added
- Hyvä Support - ensure surcharges are displayed on cart page
### Fixed
- Allow label to be translated
- Admin input for surcharges now follows tax setting of the surcharge
### Changed
- Fallback to default customer addresses when no address has been selected for quote yet

## [105.1.0] - 2022-03-29
### Added
- Support for Magento 2.4.4
- Support for Php 8.0/8.1

## [105.0.0] - 2022-01-19
### Changed
- Minimum supported Magento version is now 2.3.x for earlier versions use previous releases
### Added
- Integration with Fooman ProductFees extension
Constructor changes in Block\EnforcedAmountType and Block\MinimumAmountType

## [104.1.4] - 2021-05-07
### Fixed
- Surcharge Core: Only use billing refresh if an active surcharge requires it

## [104.1.3] - 2020-08-27
### Changed
- Rename some Functional Tests to distinguish from other Fooman extensions

## [104.1.2] - 2020-08-27
### Changed
- Rename some MFTF properties to distinguish from other Fooman extensions

## [104.1.1] - 2020-08-24
### Added
- Ids to MFTF test cases

## [104.1.0] - 2020-07-31
### Added
- Compatibility with Magento 2.4.0
- Support for Php 7.4

## [104.0.3] - 2020-02-27
### Fixed
- Need to add some more info for packaging acceptance tests

## [104.0.2] - 2020-02-14
### Added
- Acceptance tests are now available as an optional dependency
- Additional tests for covering taxation scenarios

## [104.0.1] - 2019-10-07
### Added
- Support for Php 7.3
### Fixed
- Stabilised some functional tests

## [104.0.0] - 2019-09-25
### Added
- Surcharge calculation for multi-address checkouts
Method parameter added to Model\EnforcedAmountType::calculate() and Model\MinimumAmountType::calculate()
### Fixed
- Group selector is not applied on enforced minimum amounts

## [103.1.0] - 2019-09-18
### Added
- Customisation points in surcharge models

## [103.0.9] - 2019-03-27
### Added
- Ability to enter surcharges amounts tax inclusively
- Initial MFTF acceptance test

## [103.0.8] - 2018-12-19
### Added
- Ability to restrict surcharges by country/region

## [103.0.7] - 2018-12-04
### Fixed
- Functional test on 2.1.x

## [103.0.6] - 2018-12-03
### Changed
- Improve tests to be able to run across all supported Magento versions

## [103.0.5] - 2018-12-01
### Fixed
- Include latest Surcharge Core: Factor out tax compensation amount when calculating subtotal
- Include latest Fooman Totals: Re-instate tax extension attributes on quote load
### Added
- Support for Magento 2.3

## [103.0.4] - 2018-11-07
### Changed
- Include latest Surcharge Core and Fooman Totals with alternative approach to adding totals on quote loading

## [103.0.3] - 2018-10-24
### Fixed
- Include Surcharge Core Fix: Don't use skus with Paypal carts as Magento core does not support it

## [103.0.2] - 2018-10-24
### Fixed
- Add missing property
### Changed
- Reorganised integration tests
- Improved code quality, use ::class constants

## [103.0.1] - 2018-05-14
### Fixed
- Include Surcharge Core Fix: Avoid using subtotal with discounts as older versions of Magento incorrectly update it

## [103.0.0] - 2018-05-10
### Changed
- Package name renamed to fooman/surcharge-minimum-amount-implementation-m2, installation should be via metapackage fooman/surcharge-minimum-amount-m2
- Increased version number by 100 to differentiate from metapackage
### Fixed
- Ensure removal of Surcharge, irrespective of quote save if it no longer applies

## [2.3.2] - 2018-05-05
### Fixed
- Surcharge details are previewed on cart page with more than 1 shipping option available

## [2.3.1] - 2018-04-19
### Fixed
- Unexpected Extension Attributes as array triggers error on estimate-shipping-methods

## [2.3.0] - 2018-04-05
### Added
- Ability to set a min/max order amount for surcharges
### Fixed
- Include latest fixes from Surcharge Core for Magento 2.2.3

## [2.2.0] - 2017-11-22
### Added
- New Surcharge Type to enforce a minimum order amount

## [2.1.1] - 2017-10-12
### Changed
- Updated to include latest Surcharge Core 4.0.2+

## [2.1.0] - 2017-09-19
### Added
- Support for PHP 7.1
- Support for Magento 2.2.0

## [2.0.0] - 2017-08-08
### Fixed
- Base amount on quote
- Updated to include latest Surcharge Core 3.0.4+
### Changed
- Moved currency calculation to a separate class
### Added
- Multi currency support

## [1.0.3] - 2017-05-09
### Changed
- Consistently use Small Order Fee
### Fixed
- Updated to include latest Surcharge Core 1.0.8+

## [1.0.2] - 2017-04-26
### Fixed
- Align terminology with user manual 

## [1.0.1] - 2017-04-25
### Changed
- Changed some labels in the admin

## [1.0.0] - 2017-04-25
### Added
- First Release
