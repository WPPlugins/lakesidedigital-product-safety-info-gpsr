=== LakesideDigital GPSR Product Safety Info for Online Shops ===
Contributors: lakesidedigital
Tags: gpsr, product safety, manufacturer, woocommerce, responsible person
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 7.4
Requires Plugins: woocommerce
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show manufacturer, EU responsible person, product identifiers and safety warnings on WooCommerce product pages (EU GPSR).

== Description ==

Since 13 December 2024 the EU General Product Safety Regulation (GPSR, Regulation (EU) 2023/988) asks online shops to show certain product safety information in their offers. This plugin helps you store that information once and display it consistently on your WooCommerce product pages.

**What you can manage**

* **Manufacturers** – reusable entries with name (or registered trade name or trademark), postal address, email, website or contact URL and phone.
* **Responsible persons in the EU** – reusable entries with the same contact fields, for products whose manufacturer is established outside the EU.
* **Per product:** manufacturer, responsible person, product identifier (type, model, batch or serial number), warnings and safety information (basic HTML allowed) and safety documents (PDFs or images from the media library).
* **Per variation:** override manufacturer, responsible person, identifier and warnings. Empty fields fall back to the parent product.

**How it is displayed**

* As a "Product safety" tab on the product page, or as a block below the product summary (setting).
* Shortcode `[psig_safety_info]` (optional attributes: `id="123"`, `heading="no"`).
* "Product Safety Info" block for the block editor and block themes.
* Variable products: the information switches automatically when a customer selects a variation.
* Optionally shows the SKU and the GTIN/EAN field of WooCommerce as additional identifiers.
* Clean, theme-friendly markup (`address`, `dl`, lists) with minimal CSS.

**Admin helpers**

* "Safety info" column in the product list with a status: Complete, Incomplete (hover shows what is missing) or Missing.
* Settings page under WooCommerce > Product Safety Info.

**Important:** This plugin helps you display information. It does not provide legal advice and cannot check whether your information is correct or sufficient for your products. Please check your obligations with a qualified advisor.

**Pro version (planned)**

A Pro add-on with category defaults, CSV import/export, bulk editing and feed export is planned. The free plugin is fully functional on its own and has no limits on products or entries.

== Installation ==

1. Install and activate WooCommerce.
2. Upload the plugin to `/wp-content/plugins/lakesidedigital-product-safety-info-gpsr/` or install it via Plugins > Add New, then activate it.
3. Add your manufacturers under Products > Manufacturers and, if needed, responsible persons under Products > Responsible persons.
4. Edit a product, open the "Product safety" tab in the Product data box and assign the entries.
5. Choose where the information appears under WooCommerce > Product Safety Info.

== Frequently Asked Questions ==

= Does this plugin make my shop GPSR compliant? =

No plugin can guarantee that. The plugin helps you store and display the information. Which information is required for your products, and in which language, is your responsibility.

= Which information can I show? =

Manufacturer name or trade name or trademark with postal and electronic address, the EU responsible person with postal and electronic address, product identifiers (type, batch, serial number, SKU, GTIN), warnings and safety information, and safety documents.

= I use a block theme and the tab does not show. =

The tab is added through WooCommerce's product tabs. If your single product template does not contain the "Product Details" block, add the "Product Safety Info" block to the template in the Site Editor, or use the shortcode.

= Can variations have different manufacturers or identifiers? =

Yes. Each variation has optional override fields. Empty fields use the values of the parent product.

= Does the plugin work with HPOS? =

Yes. The plugin does not touch orders and declares compatibility with High-Performance Order Storage.

= What happens to my data when I delete the plugin? =

By default your data is kept. Enable "Delete all ... data when the plugin is deleted" in the settings if you want a full cleanup.

== Privacy ==

This plugin does not connect to any external service, does not track users and does not set cookies. All data is stored in your own WordPress database. Email addresses of manufacturers and responsible persons are shown in an obfuscated form to reduce spam harvesting.

== Screenshots ==

1. Product safety information as a product tab.
2. Product safety tab in the product data box.
3. Manufacturer entry with contact details.
4. Completeness column in the product list.
5. Settings page.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
