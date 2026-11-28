=== AppCave Kit ===
Contributors: mozi2wp
Tags: apk, download, app, version, checksum
Requires at least: 7.1
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Enter your app and its versions once; show them on the landing page, the download page and in search engine data. Built for the AppCave theme.

== Description ==

AppCave Kit is for a site about one Android app. You enter the app's details and its versions on one settings screen, and they appear everywhere they are needed.

* **One settings screen** (Settings > AppCave Kit): app name, tagline, developer, category, package name, requirements, licence, price, and support, privacy and terms links.
* **Versions**: add a row per release with its number, date, file, size, SHA-256 and notes, and mark one as the latest. Upload the APK to the Media Library and the plugin fills in the size and SHA-256 for you.
* **Four blocks**: "Version picker and download" (visitors choose a version and download it), "Version history" (a table of releases), "Checksum verifier" (visitors paste the SHA-256 their phone shows and see whether it matches) and "App details".
* **Block bindings**: ordinary Paragraph, Heading and Button blocks can show the app name, the latest version, its size, its download address and more (source "appcave-kit/app"). Change the version once and every bound block follows.
* **Structured data**: MobileApplication, FAQPage and BreadcrumbList JSON-LD. When Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework or Slim SEO is active, only MobileApplication is printed so nothing is duplicated.
* **Works without JavaScript**: the picker, the download button and the checksum verifier are plain forms that also work with scripts turned off.

The plugin is built for the free AppCave theme, whose patterns switch to these blocks automatically. The blocks work in any block theme.

= Files you host =

An APK file is an Android program. AppCave Kit lets administrators (users who can manage options) upload .apk files to the Media Library; the plugin never opens, runs or changes them. You are responsible for the files you offer, for having the right to distribute them, and for keeping them free of malware. Publishing the SHA-256 lets visitors check that the file they downloaded is the one you published.

= Privacy =

AppCave Kit does not collect personal data, set cookies, or contact any outside service. The checksum check runs in the visitor's browser against the code printed on the page (or, without JavaScript, on your own server). Download links send visitors only to the addresses you entered.

== Installation ==

1. Plugins > Add New Plugin, search for "AppCave Kit", install and activate.
2. Go to Settings > AppCave Kit, fill in the app details and add at least one version.
3. With the AppCave theme, the landing and download page patterns now use your data. With another theme, add the AppCave Kit blocks to any page.

== Frequently Asked Questions ==

= Where do the size and SHA-256 come from? =

For a file uploaded to the Media Library they are calculated on the server when you upload it and saved with the version. For a file hosted elsewhere (an external address), enter them yourself.

= Can editors upload APK files? =

Not by default. Only users who can manage options may upload them. Developers can change this with the `appcave_kit_can_upload_apk` filter.

= How do I turn off the structured data? =

Return an empty array from the `appcave_kit_schema_types` filter, or change the output with `appcave_kit_schema`. The `appcave_kit_seo_plugin_active` filter tells the plugin whether an SEO plugin already prints this data.

= Why is there no star rating in the structured data? =

The plugin only prints what you enter, and it has no ratings to print. Google's rich result for apps asks for one, so the Rich Results Test will show a warning about it.

= What happens to my data if I delete the plugin? =

Deleting it from the Plugins screen removes its settings and the stored checksums. Your uploaded files stay in the Media Library.

== Screenshots ==

1. The settings screen with the app details and versions.
2. The version picker and download button on the download page.
3. The checksum verifier telling a visitor that their file matches.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
