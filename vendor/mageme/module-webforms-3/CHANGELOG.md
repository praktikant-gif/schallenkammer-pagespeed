## 3.5.4

+ New: added support for reCAPTCHA Enterprise checkbox challenge
+ New: added configuration switch for gallery files cleanup
- Fix: async form tooltip now works properly
- Fix: admin grid fixed for select fields with configured values/labels
- Fix: migration command setAreaCode error
- Fix: store view migration corrected
- Fix: dropzone validation now triggers scroll to error
- Fix: the unconfigured star rating doesn't throw an error anymore
* Other: database installation scripts replaced with db_schema.xml
* Other: add webforms_after_submit_success js event
* Other: store view result translation now applied to meta-information titles

## 3.5.3

- Fix: add store awareness for graphql form information endpoint
- Fix: v2 improved data migration error handling
- Fix: dynamic grid backend result value edit now available
- Fix: removed unneeded jquery/ui dependency from backend

## 3.5.2

- Fix: corrected before auth redirection for forms with limited access
- Fix: hide reviewUrl parameter when it's not needed

## 3.5.1

- Fix: dynamic grid remove middle row bug
- Fix: Luma Theme async form load captcha not showing up

## 3.5.0

+ New: dynamic grid input type
+ New: Hyva Themes based inline field validation
+ New: "Allow URL Filter" in result widget parameter to filter results by field
+ New: refactored captcha model for ability to easily add custom captcha types
+ New: improved logic performance for extra large complex forms
+ New: separate file cleanup settings on form edit page
+ New: GraphQL can now use JWT tokens instead of session for captcha validation
- Fix: Cloudflare compatibility with slide-out icon
- Fix: admin reply-to email attribute now set correctly for all cases
- Fix: captcha localization now set properly for all captcha types
* Change: added general email header, footer and stylesheet to default result notification

## 3.4.1

* Change Symphony email script detection mechanism

## 3.4.0

+ New: Magento 2.4.8 / PHP 8.4 compatibility
+ New: reCAPTCHA Enterprise support
+ New: gallery input field popup with search feature
+ New: slide-out form can work with limited group access now
+ New: phone auto-placeholder parameter
- Fix: admin grid fixed for extra large forms
- Fix: added crawler protection to review controller

## 3.3.3

- Fix: corrected customer area style loading
- Fix: allowed only pending status edit configuration now works as expected 
- Fix: result region field edit fixed in admin section
- Fix: grid layout in multistep form
- Fix: upload pub directory detection improved
- Fix: after submit script now works properly for forms with url redirect
- Fix: other stability improvements

## 3.3.2

+ New: added "Show Selected Values" to most of Select, Radio, Checkbox, Contact types
- Fix: form title now displayed in slide-out form

## 3.3.1

- Fix: submission success text display
* Other: email input field attribute type set to email

## 3.3.0

+ New: form "User Experience Settings" (UX) configuration
+ New: UX: form auto-save
+ New: UX: form preview before submission
+ New: upgraded modern slide-out form panel
+ New: upgraded efficient tooltip script
+ New: upgraded modern popup script
+ New: upgraded WYSIWYG Editor field type script
+ New: improved efficient star rating script
+ New: swatch field automatic contrast color for text
+ New: gallery and swatch field "Show Selected Values" parameter
+ New: dynamic CSS loading (only use CSS which is required)
+ New: greatly optimized Lighthouse performance score
+ New: rewritten Hyva compatibility module
+ New: rewritten Breeze compatibility module

## 3.2.10

- Fix: gallery field type admin ui Magento 2.4.7 fix
- Fix: submission fix for certain synced multi-db setups
- Fix: logic script submission fix for specific rules configurations
- Fix: password input fix for encrypted password if the field is empty

## 3.2.9

- Fix: {{val 0}} fixed for select type fields
- Fix: input mask arrow keys fixed
- Fix: null values fix for slide-out form
* Other: "convert newline characters" option replaced with automatic detection

## 3.2.8

- Fix: logically affected fields now properly visible in the email (non synchronous sending)
- Fix: improved reading of the store design settings in emails (synchronous sending)
- Fix: file uploads now display actual file names in CSV and XML result export
- Fix: hidden fields are now displayed in the email notification by default
- Fix: multiple instances of the state field rendering issue fixed 

## 3.2.7

- Fix: logic javascript improved for better handling of multi-level tree like logic
- Fix: region field visibility fixed for forms with multi-level tree like logic
- Fix: frontend customer result edit fixed for forms with async load enabled

## 3.2.6

- Fix: Asynchronous Sending notifications now have correct attachments
- Fix: enter key behavior change now limited to current form block only
- Fix: date of birth validation message fix
- Fix: contact field notification fix for selected contacts missing email address
- Fix: captcha error for multiple submissions for forms with enabled "Display Form After Submission"
- Fix: incorrect file urls in email notifications
- Fix: getFieldByCode method now shouldn't through error
* Other: license activation warning logic improved for the frontend

## 3.2.5

+ New: asynchronous email sending option in WebForms > Settings > Email page
+ New: significantly optimized submission performance for large forms with extensive logic
- Fix: missing input values in email notifications for forms with extensive tree-like logic rule sets

## 3.2.4

- Fix: missing elements in email when logic is tied to Select Contacts field
- Fix: scroll to top of the multistep form in the popup fixed for mobile devices
- Fix: admin ui filter fixes for logic listings components
- Fix: logically hidden data on result submission is cleaned better now
- Fix: logic price calculation for Product Options Add-on now correctly updates product price real-time
* Other: element IDs added to admin ui logic listing components

## 3.2.3

+ New: gallery input now has a configurable image preview on mouseover
+ New: Manage Forms page now has the information block added about the recent plugin updates
- Fix: add logic button on gallery input field edit page is back again
- Fix: region field now shows proper error message if the region in result was deleted from database
- Fix: date of birth field now properly handles excessive whitespaces in customer input
- Fix: quick reply insert now properly passes required field validation on result reply page
* Other: gallery field styling improved and supports smaller elements with long labels
* Other: swatch input can now be declicked and deselected
* Other: jquery.cookie library removed from the package

## 3.2.2

+ New: result_id range added to REST API "filter"
- Fix: statistics categories system value now works as intended on Manage Forms page
- Fix: missing customer name in reply templates fixed
- Fix: result reply page customer orders tab sorting fixed
- Fix: Select All mass actions now work for all results in the grid now
* Other: frontend file links replaced with text if there is no permission
* Other: webforms_before_submit JavaScript event added
* Change: Select Contact email address is not revealed in email content anymore

## 3.2.1

+ New: slide-out now supports multi-step forms
+ New: REST API "filter" parameter added to search for specific data
- Fix: PHP 8.2 admin reply message html special chars encoding fix
- Fix: multistep template fix for multiple occurrences of the same form on the same page
- Fix: fix for result information block for forms with sophisticated logic
- Fix: upgrade script fix for databases with table prefixes

## 3.2.0

+ New: customer can now reply to submission from the account area, send new messages to admin
+ New: configurable result statistics in admin area display amount of results per category (unread, replied etc)
* Change: submit.phtml changed to allow mixin 
* Change: automatic customer assignment now works only within current web-site
* Change: placeholder value now allowed on field validation
* Change: html block fields with required enabled are no longer validated
- Fix: classic file upload remove selected file fix in frontend
- Fix: result email mass action fixed in admin customer edit page WebForms tab

## 3.1.2

+ New: Html Block field now supports Page Builder editor
- Fix: logic behavior improved for "hide" rules
- Fix: logic improved for gallery type field
- Fix: data migration script fixed for deleted customer accounts

## 3.1.1

+ New: swatches input type
+ New: date picker can now have the default value
+ New: page_info variable added to email templates
+ New: Magento 2.4.6 compatibility improvements
- Change: image is not resized now if it has smaller dimensions
- Change: multi-step form scrolls to form top on next step

## 3.1.0

+ New: captcha script refactored
+ New: Cloudflare Turnstile integration added
+ New: hCaptcha integration added
+ New: region field can now be linked directly to the fixed country
- Other: stability and compatibility improvements

## 3.0.19

- Change: logic script refactored to resolve conflicts with great number of logic rules
- Change: dropzone script refactored to allow multiple usages of the same form on the page
- Change: added pager to customer order grid on results reply page
- Change: removed width controls enable/disable switches from form edit page
+ Fix: form description can now be translated by csv file as well

## 3.0.18

+ New: unread counter speed optimizations
- Fix: newsletter subscription can be checked by default
- Fix: logic rules field visibility issues solved for specific form configurations 
- Change: radio group email template variable now display db value
- Change: hidden can now store URL parameter
- Change: customVar, widget, block codes now work in hidden field values
- Change: datepicker field init script moved from layout to template

## 3.0.17

+ New: Google Map input field type
+ New: Admin notification sender name and email parameters
+ New: Improved custom variables support in success text
+ New: Custom variables support in form scripts
+ New: Text UPPERCASE/lowercase transformation on save
+ New: reCAPTCHA now works with locale languages
- Fix: hashed symbols when using {{...}} with pre-filled fields
- Fix: logic fix for disabled fieldsets
- Fix: access denied message for forms with limited access
- Fix: newline characters in form scripts 

## 3.0.16

+ New: hide label option in the fieldset design tab
- Fix: date of birth field year rendering fixed for some locales
- Fix: admin forms now render select groups correctly

## 3.0.15

+ New: regex validation improved and now supports flags
+ New: customer ip address column is now available in results grid
- Fix: multiselect grid columns now display all multi-selected values
* Other: minor fixes

## 3.0.13

+ Fix: date input is now formatted to store locale in emails
+ Fix: date range validation without year specified fixed


## 3.0.12

+ New: Magento 2.4.5 compatibility
+ New: phone number input type
+ New: field mask input
+ New: success text as a session message parameter on redirection
+ New: manage quick responses admin ui improved
+ New: year support added in disabled dates in date picker
+ New: option to set which result statuses allow customer to edit it
+ New: store view parameter added to result widget
- Fix: field validation fixed for hidden fieldset
* Other: date range is now additionally checked on PHP level 

## 3.0.11

- Fix: state/province fixed for customer registration approval
- Fix: approval notification fixed on customer edit page
+ Other: WebForms position in Magento admin menu updated

## 3.0.10

- Fix: Gallery image is now visible in the PDF export
- Fix: PHP 8 compatibility improvements
+ Other: minor admin ui styling changes

## 3.0.9

- Fix: Magento 2.4.4 / PHP 8.1 compatibility fixes

## 3.0.8

+ New: Hyvä Themes compatibility introduced
+ New: option to switch data presentation for select fields in admin grid
+ New: rating block refactored for result listing widget
+ Fix: accessible datepicker visibility fixed
+ Other: miscellaneous small code fixes

## 3.0.7

- Fix: button with popup template compatibility fixed

## 3.0.6

+ New: Magento 2.4.4 / PHP 8.1 compatibility
+ New: prefill cc or bcc of reply with admin email
+ New: button with popup form widget improved
+ New: right slide-out text orientation changed
- Fix: double customer email notification fixed
- Fix: tooltip visibility in slide-out form fixed
- Fix: migration script fixed for db with prefix

## 3.0.5

- Fix: impossible to delete customer with results fixed
- Fix: deleted website caused problems in results listing fixed
- Fix: compatibility with Swagger fixed
* Other: technical code improvements

## 3.0.4

+ New: its now possible to turn off the WebForms admin toolbar
- Fix: plugin now works correctly in configurations with db table prefixes

## 3.0.3

- Fix: result filter performance greatly improved for extra large forms
- Fix: all text and hidden field value variables from v2 are working now
- Fix: disabling Use Unique IDs is working as expected now
* Other: small fixes and general improvements  

## 3.0.2

- Fix: result widget image size is now set from widget parameters
- Fix: conditional logic fixed for Contact field type
* Other: improved admin ui compatibility with other 3rd party plugins
* Other: small fixes and improvements  

## 3.0.1

+ New: GraphQL support added
- Fix: customer account Add/View/Edit permissions are now more strict
- Fix: reply-to email address was not set properly on some forms
- Fix: customer result editing is not affected by FPC anymore
- Fix: enabling Magento translations is now applied to almost all text parameters
* Other: miscellaneous small improvements

## 3.0.0

- Initial release