# Changelog
All notable changes to this project will be documented in this file.

* `release: 1.8.3 <24/09/2024>`
    - Added: Improved request handling by adding a separate method.
    - Fixed: Improved handling of `strstr()` as it returns an error when a null locale ID is provided.
    - Fixed: Handled error statuses for success; previously, it returned an error when the status code set to `201`.
* `release: 1.8.2 <24/09/2024>`
    - Added: Event trigger to pass a param from external extension via observer
    - Fix: Refactor code to pass multiple type of requests (get, post) for Deepl API
* `release: 1.8.1 <18/09/2024>`
    - Added: Deepl character translation usage information add
* `release: 1.8.0 <17/09/2024>`
    - Added: Dry mode, logging enable/disable functionality
* `release: 1.7.10 <09/08/2024>`
  - Fixed: Block Tranlation issue of Identifier value
* `release: 1.7.9 <11/07/2024>`
  - Fixed: DEEPL API string encode and decode remove to fix issue with pageBuilder html trim
* `release: 1.7.8 <24/06/2024>`
  - Fixed: Cloud docker intsallation issue
* `release: 1.7.7 <21/06/2024>`
  - Added: Support for `taghandling`, allowing you to choose whether to handle tags as HTML or XML.
  - Added: Dropdown in the admin configuration to set the formality level for DeepL translations, supporting DE, FR, IT, ES, NL, PL, PT-BR, PT-PT, JA, and RU languages.
* `release: 1.7.6 <13/05/2024>`
  - Added: Support of `Bundle` products.
  - Added: Handle special character for the widget conditions.
* `release: 1.7.5 <19/04/2024>`
  - Added: docs update for language changes
* `release: 1.7.4 <10/05/2024>`
  - Added: norwegian support add
* `release: 1.7.3 <19/04/2024>`
    - Added: verticalbar error fix
* `release: 1.7.2 <19/04/2024>`
    - Added: Backticks handling error fix
* `release: 1.7.1 <19/04/2024>`
    - Added: Backticks handling, Mainly used by pagebuilder
* `release: 1.7.0 <07/03/2024>`
    - Added: Support for the translation of **Custom Options**
* `release: 1.6.8 <18/01/2024>`
    - Fix: JsonSerializable functionality disrupted following removal of `Zend\Stdlib\JsonSerializable`.
* `release: 1.6.7 <18/01/2024>`
    - Fix: SecureHtmlRenderer::class not found
* `release: 1.6.6 <20/12/2023>`
    - Fix: Compatibility issue with PHP7.3 and Magento 2.3.x version
* `release: 1.6.5 <30/10/2023>`
    - Update extension menu sorting
* `release: 1.6.4 <22/10/2023>`
    - Fix: Compatibility issue with PHP8.2
    - Fix: Remove third-party module class from the dependency
* `release: 1.6.3 <13/10/2023>`
    - Fix: Issue with the License key registeration
* `release: 1.6.2 <25/09/2023>`
    - Fix: CMS page translation identifier issue
* `release: 1.6.0 <31/08/2023>`
    - Added: Source language feature
    - Fix: CLI range bug
* `release: 1.5.3 <22/08/2023>`
    - Added: Feature to store both the source and target languages for the connection.
* `release: 1.5.2 <10/08/2023>`
    - Added: Support for Ukrainian language using DeepL API.
* `release: 1.5.1 <10/08/2023>`
    - Change key type "text" to "obscure"
* `release: 1.5.0 <08/08/2023>`
    - Added: New field to exclude tags with deepL API
    - Fix: Translation not working properly with all magento editor variable
* `release: 1.4.4 <07/08/2023>`
    - Existing CMS page & block translation issue fix
* `release: 1.4.3 <09/06/2023>`
    - Fix: HTML enity code in attribute values
* `release: 1.4.2 <09/06/2023>`
    - Update composer dependencies and PHP version
* `release: 1.4.1 <09/06/2023>`
    - Minor code sniffer fixes
* `release: 1.4.0 <09/06/2023>`
    - Store Code issue fix for console command.
* `release: 1.3.0 <24/03/2023>`
    - Default values add for product, category and page field selection.
* `release: 1.1.0 <15/07/2022>`
* `feature: 1` Notification to admin when deepL add new language
* `feature: 2` Add Multi Language Supports inclues 
