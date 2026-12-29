=== Sim0 CLP Hazard Labels: GHS Pictograms, H and P Statements and UFI for WooCommerce ===
Contributors: joesimo
Tags: clp, hazard label, hazard pictograms, ufi, clp woocommerce
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
WC requires at least: 8.5
WC tested up to: 11.3
Stable tag: 1.0.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Show CLP hazard labels on WooCommerce product pages: GHS pictograms, signal word, H and P statements and UFI, for candles, oils and cleaners.

== Description ==

Shops that sell candles, wax melts, essential oils, cleaning products, paints, resins and similar mixtures often have a CLP hazard label on the pack. In the EU, the 2024 revision of the CLP Regulation (Regulation (EU) 2024/2865) adds Article 48a: from 1 January 2028, a distance sales offer such as a product page has to show the label elements of Article 17, including pictograms, signal word, statements, supplier details, nominal quantity and UFI. Sim0 CLP Hazard Labels lets you show the same label elements on the product page, so shoppers can see them before they buy.

= Label elements =

* Hazard pictograms GHS01 to GHS09, drawn as plain SVG images
* Signal word: Danger or Warning
* Hazard statements (H and EUH codes) and precautionary statements (P codes), picked from built-in lists. The English texts come from Annexes III and IV of the CLP Regulation (consolidated version of 1 July 2026), so you do not have to type them
* Substances named on the label
* UFI (unique formula identifier), checked for the XXXX-XXXX-XXXX-XXXX format
* Nominal quantity
* Supplier name, address and phone, with a store default for products that have none of their own
* Optional link to the safety data sheet

= Quick start =

1. Go to WooCommerce > Settings > Products > Hazard labels and choose where the label shows. Enter your default supplier.
2. Edit a product and open the Hazard labels tab in the Product data box.
3. Tick the pictograms, pick the signal word and search the H, EUH and P statements by code or text.
4. Update the product. The label shows on the product page.

= Where the label shows =

* In its own product tab (you can rename the tab)
* Below the price
* Below the add to cart button
* Anywhere with the `[sim0_hazard_label]` shortcode, or `[sim0_hazard_label id="123"]` for a given product

Works with classic themes such as Storefront and with block themes such as Twenty Twenty-Five.

= Other details =

* Simple and variable products. For a variable product, the label set on the product covers all of its variations
* Bulk edit: show or hide the label, set the signal word and add, remove or set pictograms on many products at once from Products > All Products
* Products list filter and column: filter Products > All Products by hazard label status (Shown or Not set), signal word (Danger or Warning) or GHS pictogram (GHS01 to GHS09) before bulk editing
* The closing line "Always follow the information on the product label." can be changed or hidden with the `sim0hzl_label_note` filter
* Developer filter `sim0hzl_label` for the label elements
* Declares compatibility with High-Performance Order Storage (HPOS) and the Cart and Checkout blocks
* No tracking, no ads, no external requests
* Opt-in clean uninstall

= Important =

This plugin displays the label elements you enter. It does not classify products and it is not legal advice. What you show must match the label on the product. Check your obligations with a qualified advisor.

= Pro version =

This plugin is complete and stays free. A separate paid plugin, [Hazard Labels (CLP) for WooCommerce](https://joesimo.gumroad.com/l/hazard-labels-clp), is $49 a year and adds a label for each variation, category defaults, a short label summary in the cart, checkout, order emails and order pages, CSV import and export, a report of published products with a missing or incomplete label, built-in statements and signal word in all 24 official EU languages, and a wording field for statements that have a blank or a choice. Activate it while this plugin is still active and your product pages keep showing the labels you entered here read-only until you import them or choose Stop showing them in the Hazard labels settings. The import is offered on the Plugins screen and stays available in the Hazard labels settings; it fills empty fields only, does not change your data in this plugin, and lets you edit the labels there and use them in the cart, checkout and orders. The free plugin pauses while the paid plugin is active, so two labels are not shown.

== Installation ==

1. Install and activate WooCommerce.
2. In WordPress, go to Plugins > Add New, search for "Sim0 Hazard Labels", then install and activate it.
3. Go to WooCommerce > Settings > Products > Hazard labels and check the store settings.
4. Edit a product, open the Hazard labels tab in the Product data box, enter the label elements and update the product.

== Frequently Asked Questions ==

= Can I set the signal word or pictograms on many products at once? =

Yes. In Products > All Products, tick the products, choose Edit under Bulk actions and click Apply. The hazard label fields are at the bottom of the bulk edit box: Show label, Signal word and Pictograms. For pictograms, tick the ones you want and choose Add ticked, Remove ticked or Use only ticked, then click Update. Use only ticked with no boxes ticked removes all pictograms from the selected products. Fields left on No change keep each product's own value. H, EUH and P statements, UFI, substances, quantity and supplier stay per product and are not changed by bulk edit. The Hazard label column then shows which products show a label.

= I activated the plugin but my shoppers see nothing. What do I do? =

Nothing shows until a hazard label is set up on a product. After activation, a short notice on the Plugins screen links to your newest product: open the Hazard labels tab in the Product data box and pick the pictograms, signal word and statements, then update the product. The notice goes away once that is done, or for good when you dismiss it. The plugin shows no notices on other admin screens. The settings page also says whether anything is showing yet.

= Where do I enter the label? =

Edit a simple or variable product and open Product data > Hazard labels.

= Where are the settings? =

WooCommerce > Settings > Products > Hazard labels.

= Can I type my own statement text? =

No. The statements are shown with the built-in English texts from the regulation, so they always match the code. Optional hints in angle brackets that apply only "if" something is known (for example the route of exposure in H340 or H350) are left out. Statements that have a choice or blank to complete, such as P264 or EUH208, are shown as written in the regulation.

= Which languages are the statements in? =

English. The rest of the label (headings, pictogram names, signal words) is translation ready.

= Can I set a different label for each variation? =

Not in this plugin. The label set on a variable product covers all of its variations.

= What happens if the UFI or the link is wrong? =

The field is not saved, the old value stays, and an error message tells you the expected format.

= Does the plugin send any data anywhere? =

No. It makes no external requests and does not track anything. All data stays in your WordPress database.

= Is data removed when I delete the plugin? =

Only if you tick "Remove data on uninstall" in the settings before deleting the plugin. This keeps your labels safe if you delete and reinstall.

= What is a UFI? =

A UFI is a unique formula identifier, a 16 character code in the format XXXX-XXXX-XXXX-XXXX that links a product to its formula for poison centres. If your product label has one, enter it in the UFI field and the plugin shows it with the label. The plugin checks the format only.

= Do I have to show the CLP label on my product page? =

From 1 January 2028, Article 48a of Regulation (EU) 2024/2865 says a distance sales offer for a hazardous substance or mixture, such as a product page, has to show the label elements of Article 17, including pictograms, signal word and statements. Check with a qualified advisor whether your products are in scope. The plugin displays the label elements you enter. It does not classify your product.

= How can I see which products already show a hazard label? =

Open Products > All Products. The Hazard label column says Shown (in green) for products that show a hazard label and Not set for the rest. Hover over Shown to see the active signal word, pictograms and statement counts. Use the Filter by hazard label dropdown above the table to show only products with a label, without a label, with a specific signal word (Danger or Warning), or with a specific GHS pictogram (GHS01 to GHS09) before bulk editing. You can hide the column under Screen Options.

= Does it show the GHS hazard pictograms? =

Yes. CLP uses the nine GHS hazard pictograms, GHS01 to GHS09. Tick the ones on your label and they show on the product page with the signal word and the H and P statements.

== Screenshots ==

1. A CLP hazard label with GHS pictograms, signal word, H and P statements, UFI and supplier in its own tab on a product page (Storefront theme).
2. The Hazard label tab in the product editor, with pictogram, H statement and P statement pickers.
3. Store settings for the supplier details and tab title under WooCommerce > Settings > Products > Hazard labels.
4. The Hazard label column in Products > All Products shows which products show a label.
5. Hazard label fields in Products > Bulk actions > Edit set the signal word and pictograms on many products at once.
6. New in 1.0.5: Filter Products > All Products by hazard label status, signal word or GHS pictogram before bulk editing.

== Changelog ==

= 1.0.6 =
* Fixed: the Plugins page and the settings page could load slowly while the setup notice was shown.

= 1.0.5 =
* New: Filter by hazard label dropdown in Products > All Products, so you can filter by Shown, Not set, signal word (Danger or Warning) or GHS pictogram (GHS01 to GHS09) before bulk editing.
* Clearer Hazard label column: Shown is now color-coded in green, and hovering over Shown lists the active signal word, pictograms and statement counts for that product.

= 1.0.4 =
* New: bulk edit. In Products > All Products, choose Bulk actions > Edit to show or hide the hazard label, set the signal word, and add, remove or set pictograms on many products at once. Fields left on No change keep each product's own value. Statements and the other label fields are not changed.

= 1.0.3 =
* New Hazard label column in Products > All Products: it says Shown or Not set for each product, so you can spot products that still need a label. Hide it under Screen Options if you do not need it.
* Clearer plugin name, short description, FAQ and new screenshots.
* Tested with WordPress 7.2.

= 1.0.2 =
* Settings and Plugins screen: a Get Pro link to the paid Hazard Labels (CLP) plugin on Gumroad.
* Readme: launch offer of 25% off the first year with code LAUNCH25, through December 31, 2026.

= 1.0.1 =
* The setup notice now shows only on the Plugins screen and can be dismissed for good.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.6 =
Fixes slow loading on the Plugins page and the Hazard labels settings page while the setup notice is shown.

= 1.0.5 =
Adds a Filter by hazard label dropdown to Products > All Products and a color-coded Hazard label column with active label tooltips.

= 1.0.4 =
Adds hazard label fields to Products > Bulk actions > Edit, so you can set the signal word and pictograms on many products at once.

= 1.0.3 =
Adds a Hazard label column to the Products list. Tested with WordPress 7.2.

= 1.0.2 =
Adds a Get Pro link on the Plugins screen and on the Hazard labels settings page.

= 1.0.1 =
The setup notice shows only on the Plugins screen.

= 1.0.0 =
Initial release.
