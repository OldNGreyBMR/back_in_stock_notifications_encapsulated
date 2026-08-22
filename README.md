# Zen Cart - back in stock notifications - encapsulated plugin version
back in stock notifications zc2.2.2 PHP 8.2 to 8.5 Version: 4.0

Enhancements
A link is displayed after the "sold out" or "out of stock" banner in the main product listing.


For the customers account to display unsubscribe options the admin setting Configuration | Customer Details |Customer Product Notifications Status MUST be set to 1

Based on version 3.5 spawned from Torvista's work on v3.2.2
# Zen Cart - Back in Stock Notifications
Torvista's notes"
If a product is out of stock, customers can subscribe/request to receive a notification when that product becomes available again.

## Differences to date from the version 12 in Zen Cart Plugins

Bugfix: duplicate subscription links displayed.
Fixes for warnings in strict mode/php8 compatibility.
Removal of some unnecessary files.
Multiple minor code-tightening not affecting functionality.

## Changelog
2026-08-22: BMH
Version 4.0
encapsulated plugin
only tested on zc2.2.2 with Bootstrap 3.8.0


2026-08-20: BMH
non-encapsulated version
updated for zc 2.2.2
all language file in lang format

2022-08-25: BMH
updated version number to 3.2.2
reincluded /modules/ceon_form_bis 
included products_model in admin displays with link to product
included product_model in emails
removed redundant fields in email that were never referenced
declared arrays and variables to comply with PHP8.0
corrected full date displayed to be "Y:m:d H:i:s"

16/02/22:
Bugfix for duplicated subscription links when no login required.
Removed: /modules/ceon_form_bis as functionality duplicated in observer class
Modified: observers made auto-loading
Removed: unnecessary observer loaders 
Bugfix for missing product_model in account BISN listing
Bugfix for missing image in account BISN listing, Update button
Modified: language defines
Removed: modified core file functions_general
Removed: empty language folders
Shopfront: miscellaneous IDE recommandations, strict comparisons, short-array syntax