# Change Log

## [11.5.0] - 2025-02-20
### Added
- Support for Php 8.4

## [11.4.3] - 2024-06-05
### Fixed
- Streamline quote total saving updates

## [11.4.2] - 2024-05-09
### Fixed
- Restore wrongly cleaned up order totals

## [11.4.1] - 2024-04-29
### Fixed
- Wrong condition on order totals clean up

## [11.4.0] - 2024-03-18
### Added
- Support for Php 8.3
### Changed
- Code style updates for newer Magento Coding Standard

## [11.3.0] - 2024-03-10
### Added
- Added setTaxPercent() and getTaxPercent() to Api/Data/TotalInterface

## [11.2.0] - 2024-03-08
### Added
- Keep track of sort order via DB for QuoteAddressTotals

## [11.1.0] - 2024-03-07
### Added
- Added optional sort order to Api/Data/TotalGroupInterface

## [11.0.0] - 2024-03-05
### Added
- Added setOrderId() and getOrderId() to Api/Data/OrderTotalInterface
### Fixed
- Support payment methods that don't use OrderRepositoryInterface and instead use loadByIncrementId()
- Avoid saving Fooman order totals if order was saved without id

## [10.2.0] - 2023-04-21
### Added
- Additional indexes on fooman_totals_quote_address

## [10.1.0] - 2023-02-09
### Added
- Support for Php 8.2
### Fixed
- Ensure extension attributes are added to invoices and creditmemos if not loaded via repository

## [10.0.0] - 2022-02-16
### Changed
- Dropped support for Magento 2.2.x
- Converted to use db_schema.xml

## [9.3.0] - 2022-01-29
### Added
- Support for Php 8.0 and 8.1

## [9.2.0] - 2020-07-28
### Changed
- Compatibility with Magento 2.4, for Magento 2.1 and below use earlier versions
### Added
- Support for Php 7.4
- Additional access methods to retrieve totals from DB and associated indexes

## [9.1.1] - 2020-06-16
### Added
- Database Column Index for Migrations

## [9.1.0] - 2019-10-03
### Added
- Support for Php 7.3
### Fixed
- Address some code style issues

## [9.0.0] - 2019-03-08
### Added
- Ability to retain base price as entered for tax inclusive calculations
- getBasePrice() and setBasePrice($amount) to Api\QuoteAddressTotalInterface

## [8.0.2] - 2018-11-30
### Added
- Support for Magento 2.3.0

## [8.0.1] - 2018-11-08
### Fixed
- Also re-instate tax extension attributes on quote load

## [8.0.0] - 2018-10-30
### Added
- removeByTypeId() to Api\TotalGroupInterface
### Changed
- Changed implementation of re-instating extension attributes on quote load (use LoadHandler instead)
- CartGet class renamed to CartTotalGet to match plugin subject
- Fix some phpdocs
- reorganised unit tests

## [7.1.2] - 2018-10-03
### Fixed
- We might not yet have a persisted order object when the invoice totals are calculated

## [7.1.1] - 2018-07-17
### Fixed
- Trigger total collect on extension attributes on cart load to cater for split checkouts

## [7.1.0] - 2018-05-09
### Added
- Ability to delete quote totals by type_id

## [7.0.0] - 2018-05-04
### Changed
- Moved deletion of quote totals to just before saving new ones
### Added
- Helper to flatten extension_attributes

## [6.0.2] - 2018-04-19
### Added
- Workaround for unexpected array in extension attributes

## [6.0.1] - 2018-04-04
### Fixed
- Retrieve corresponding order total always from DB

## [6.0.0] - 2018-04-04
### Changed
- Preserve Extension Attributes in registry during workaround
  (changed constructor in Fooman\Totals\Plugin\CartGet)
### Fixed
- Update corresponding FoomanOrderTotal when invoicing/refunding

## [5.1.3] - 2018-01-25
### Fixed
- Temando workaround also needs to run on tax exclusive totals

## [5.1.2] - 2018-01-25
### Fixed
- Use addressId consistently

## [5.1.1] - 2018-01-22
### Fixed
- Bring back CartGet plugin

## [5.1.0] - 2018-01-19
### Added
- Ability to delete Fooman Quote Total by Type Id

## [5.0.0] - 2018-01-19
### Changed
- Improved type handling
- QuoteAddressTotalManagement constructor changed
### Added
- Workaround for Temando Shipping Extension Attribute issue
- Ability to delete Fooman Totals for Quotes

## [4.2.0] - 2017-12-15
### Added
- Ability to delete Quote Address Totals
### Changed
- Improved Type Handling

## [4.1.1] - 2017-10-12
### Changed
- Cover more invoicing/refunding workflows

## [4.1.0] - 2017-09-16
### Added
- Support for PHP 7.1
- Support for Magento 2.2.0

## [4.0.1] - 2017-08-04
### Added
- Handle updating of amount invoiced and refunded

## [4.0.0] - 2017-07-31
### Changed
- Constructor of Invoice/CreditMemo observer classes
- TotalManagement Classes now require code parameter

## [3.0.0] - 2017-07-12
### Added
- Taxes for totals
- Ability to store label with total
- Methods to TotalInterface for tax handling
### Changed
- Implement MEQP2 suggestions - privatised properties
- Plugins and Observers now use transactions to save totals
- Introduced more specific OrderTotalInterface
- Removed inaccurate storeData method from QuoteAddressTotalManagement

## [2.1.1] - 2017-06-16
### Fixed
- Invoice and creditmemo plugins added extension attribute twice

## [2.1.0] - 2017-06-14
### Added
- Ability to look up total by address id
### Fixed
- Magento does not use the CartRepositoryInterface correctly

## [2.0.2] - 2017-06-12
### Added
- List supported php versions

## [2.0.1] - 2017-06-08
### Fixed
- ResourceModel id reference

## [2.0.0] - 2017-06-03
### Changed
- Added multi currency support (2 new methods on TotalInterface)
- Improved Service Contracts, renamed QuoteTotalInterface to QuoteAddressTotalInterface

## [1.0.2] - 2017-04-26
### Changed
- Finalise API

## [1.0.1] - 2017-04-19
### Changed
- Synchronise naming of extension attributes

## [1.0.0] - 2017-04-17

## [0.9.0] - 2017-01-23
### Added
- First Release
