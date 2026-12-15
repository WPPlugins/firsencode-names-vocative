=== Firsencode Names Vocative – Кличний відмінок ===
Contributors: firsencode
Tags: ukrainian, polish, vocative, names, email
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Кличний відмінок імен: Анна → Анно!, Андрій → Андрію!, Piotr → Piotrze! Vocative case for Ukrainian and Polish names in emails, pages and code.

== Description ==

Ukrainian and Polish use the vocative case (кличний відмінок, wołacz) to address a person. This free plugin turns a first name into the vocative:

* **Dictionaries** of 150+ common Ukrainian and 180+ Polish names, editable in **Users → Name vocatives** (search, add, edit, delete, CSV import/export).
* **Rules** for names that are not in the dictionary (Ганна → Ганно, Оля → Олю, Марія → Маріє, Петро → Петре, Марко → Марку, Андрій → Андрію, Василь → Василе, Олег → Олеже, Федір → Федоре, Іван → Іване). Hyphenated names (Анна-Марія → Анно-Маріє) and different apostrophes are supported.
* **Polish** (Latin-script names): Anna → Anno, Kasia → Kasiu, Piotr → Piotrze, Marek → Marku, Tomasz → Tomaszu, Jan → Janie, Robert → Robercie, Michał → Michale. On automatically when the site language is Polish, or switch it on or off in the settings. When Polish is off, Latin-script names are returned unchanged.
* **WooCommerce emails:** use `{customer_vocative}` in an email subject, heading or additional content — it becomes the customer's first name in the vocative ("{customer_vocative}, дякуємо за замовлення!" → "Миколо, дякуємо за замовлення!").
* **Email greeting:** WooCommerce customer emails greet in the vocative ("Hi Миколо,"), switchable.
* **Shortcode:** `[firsencode_vocative name="Анна"]`, or `[firsencode_vocative]` for the logged-in user's first name; `default="друже"` is shown to guests and users without a first name.
* **For developers:** `firsencode_get_vocative( 'Анна' )` and the `firsencode_vocative` filter. Used automatically by Firsencode Cart Reminder and WayforPay Subscription emails when active.
* Optional: add first names from new WooCommerce orders to the dictionary for review (off by default; only the first name is stored).

= Українською =

Плагін ставить ім’я в кличний відмінок, щоб звертатися до клієнтів правильно: «Миколо, дякуємо за замовлення!», «Олено, ваше замовлення вже в дорозі». Кличний відмінок працює в листах WooCommerce (тег `{customer_vocative}` і привітання на ім’я в кличному відмінку), у шорткоді `[firsencode_vocative]` і в коді через `firsencode_get_vocative()`. Словник понад 150 українських і 180 польських імен можна редагувати, а для решти імен плагін застосовує правила.

= Privacy =

The plugin does not connect to any external services and does not track users. All data stays in your WordPress database. The optional name collection (off by default) stores only the billing first name of new orders in the plugin's dictionary table, without linking it to the order or the customer.

This is an independent plugin by Firsencode. It is not affiliated with, endorsed by or sponsored by WooCommerce or WayforPay. WooCommerce and WayforPay are trademarks of their respective owners.

== Installation ==

1. Upload the ZIP in **Plugins → Add New → Upload Plugin** and activate it. The dictionary is created on activation.
2. Review or extend the names in **Users → Name vocatives**.

== Frequently Asked Questions ==

= A name is converted wrongly. =

Add it to the dictionary with the correct vocative — the dictionary always wins over the rules.

= What happens to my edits when the plugin is updated? =

They are kept. Updates only add new names and fix entries that had no vocative.

= What is removed when I delete the plugin? =

The dictionary table and the plugin's options.

== Screenshots ==

1. The names dictionary in Users → Name vocatives: search, edit, and "Suggest" fills in the vocative for a new name.
2. CSV import and settings: the vocative greeting in WooCommerce emails, collecting names from orders and Polish names.

== Changelog ==

= 1.4.0 =
* Changed: the code is split into small classes (dictionary, settings, WooCommerce, shortcode, admin screen). Behaviour, settings and the developer API (`firsencode_get_vocative()`, the `firsencode_vocative` filter) are unchanged.

= 1.3.1 =
* Changed: translations are loaded by WordPress itself (translate.wordpress.org); the plugin no longer calls load_plugin_textdomain().

= 1.3.0 =
* New: Polish names (wołacz). A bundled dictionary of 180+ Polish names and rules for the rest: Anna → Anno, Kasia → Kasiu, Piotr → Piotrze, Marek → Marku, Paweł → Pawle. On automatically for Polish sites; a setting turns it on or off.
* New: Language column in the dictionary and an optional `lang` column (uk/pl) in CSV import and export.
* Changed: the code uses the unique `firsencode_vocative` prefix. The developer function is now `firsencode_get_vocative()` (replaces `ua_names_get_vocative()`). Settings are moved automatically.
* Security: the dictionary search uses fully prepared SQL queries.

= 1.2.0 =
* New: the greeting of WooCommerce customer emails is in the vocative ("Привіт, Микола" → "Привіт, Миколо"). On by default, can be switched off in Users → Name vocatives. Addresses and admin emails are not changed.
* New: `default` attribute of the shortcode for guests and users without a first name: `[firsencode_vocative default="друже"]`.
* Changed: when a user profile has no first name, the WooCommerce billing first name is used (shortcode and new-account emails).

= 1.1.0 =
* Fix: the dictionary was not loaded on activation (wrong file path), so all names went through the rules.
* Fix: "Save" and "Delete" in the admin table acted on the wrong row (the row number was used instead of the name ID), which could overwrite another name.
* Fix: rules for -о (Петро → Петре, Марко → Марку), consonant + я (Оля → Олю), -г (Олег → Олеже), -ір/-ів (Федір → Федоре), hyphenated names, apostrophes, full names ("Іван Петренко" → "Іване Петренко").
* Fix: dictionary error "Станіслав → Станіслав", duplicate entries; 50+ names added.
* New: {customer_vocative} WooCommerce email placeholder, [firsencode_vocative] shortcode, firsencode_vocative filter.
* New: search, pagination, CSV export, validation and capability checks in the admin; Ukrainian translation.
* Changed: collecting names from orders is now optional and off by default; it also works with the block checkout.
* Changed: the admin screen moved to Users → Name vocatives.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.4.0 =
Internal code cleanup. No changes to features or settings.

= 1.3.1 =
Translations are now loaded by WordPress. No other changes.

= 1.3.0 =
Adds Polish names. Developers: use firsencode_get_vocative() instead of ua_names_get_vocative(). Settings are kept.

= 1.2.0 =
WooCommerce customer emails greet customers in the vocative; new default attribute for the shortcode.
