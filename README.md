# Zen Cart - back in stock notifications - encapsulated plugin version
back in stock notifications for zc2.1 to zc2.2.2 PHP 8.2 to 8.5 Version: 4.0

## Functionality
If a product is out of stock, customers can subscribe / request to receive a notification when that product becomes available again.
A link is displayed after the "sold out" or "out of stock" banner in the main product listing as well as in the product details page. This follows the same process as the earlier versions.

For the customers account to display unsubscribe options the admin setting Configuration | Customer Details | Customer Product Notifications Status MUST be set to 1

# Enhancements
A link is displayed after the "sold out" or "out of stock" banner in the main product listing as well as in the product detils page.
No core file or template file changes are required.
The unique (to CEON/Conor) method of building the forms and emails using templates and variable substitutions has been fully retired. It has been rewritten as standard Zen Cart PHP templates (plain markup + zen_draw_form() / zen_image_submit(), no placeholder engine).  See Changelog below.
Works with Bootstrap template 3.8.0 and Zencart Responsive Classic Redesign 7.1 although the product details page in Classic Redesign is a bit clunky.

This version uses the zen_config() function introduced in zc2.3.0 and is included in the plugin files.

Based on BISN version 3.5 by OldNGrey, which was spawned from Torvista's work on v3.2.2

## Installation/Upgrade
This is a plugin version with all files under zc_plugins folder.
On installation it removes all legacy files as listed in version 3.2.2 and my 3.5 version.
It cannot detect changes made to zen cart core files such as functions_general.php or template files. These you will have to revert yourself.
Email templates are copied to the main email folder in the root of the site. They are required to be located there to work. If the email templates have been modified, they will not be overwritten.
Uninstalling the plugin will not remove any BISN database tables.

## Background
> ### Torvista's notes from v3.2.2
> This fileset is based on the original CEON version, not the forked ajax version. Neither are supported by the original developers.

> I've been modifying it for years, multi-language (now included) and attributes handling being the most significant omissions from the original code.

> As a result, this code is hugely different from the plugin version, so always test on a development server: DO NOT drop it into your production server without testing first.

> ### Ceon XHTML template (Torvista notes)
> This plugin uses a unique (to CEON/Conor) method of building the forms and emails using templates and variable substitutions.
> Note that the original documentation in the docs folder has NOT been updated, so the file list is out of date.
> It's complicated to understand/modify, and something that at some point needs replacing by ZC core methods... feel free to have a go and contribute that.

> ## Problems/Ideas
> Any problems or suggestions: open an issue in GitHub, not in the forum.


## Changelog
2026-08-22: OldNGrey (BMH)
--------------------------
Version 4.0  encapsulated plugin

only tested on zc2.1 to zc2.2.2 with templates Bootstrap 3.8.0  and Zencart Responsive Classic Redesign 7.1  and PHP 8.2 to 8.5

The unique (to CEON/Conor) method of building the forms and emails using templates and variable substitutions has been fully retired. It has been rewritten as standard Zen Cart PHP templates (plain markup + zen_draw_form() / zen_image_submit(), no placeholder engine).

Preserved 1:1: every id/class/anchor   (#back_in_stock_notification_form, inputLabel, buttonRow, the Account table classes), all field names (cofnospam, notify_me, stay_subscribed_to[]), the reCAPTCHA hook, language constants, and pre-escaped value handling — so your CSS, anchors, POST handlers, and Torvista's reCaptcha plugin work unchanged.


2026-08-20: BMH
---------------
vesion 3.5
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
