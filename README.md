# AppCave Kit – WordPress Plugin for APK Download Pages, App Versions and SHA-256 Checksums

[![WordPress 7.1+](https://img.shields.io/badge/WordPress-7.1%2B-21759b?logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-777bb4?logo=php&logoColor=white)](https://www.php.net/)
[![License: GPL v2+](https://img.shields.io/badge/License-GPLv2%2B-blue)](https://www.gnu.org/licenses/gpl-2.0.html)
[![Version 1.0.0](https://img.shields.io/badge/version-1.0.0-orange)](readme.txt)

**AppCave Kit** is a free WordPress plugin for sites about one Android app. Enter the app and its versions **once**, and they show up everywhere they're needed: a **version picker with a download button**, a **version history table**, a **SHA-256 checksum verifier**, **app details** and **MobileApplication structured data** for Google.

It's the companion plugin to the [AppCave block theme](https://github.com/mozi2wp/appcave), and its blocks work in any block theme.

![AppCave Kit download page with the version picker, app details and checksum](.github/screenshots/download-page.png)

## Features

| | |
| --- | --- |
| **One settings screen** | Settings → AppCave Kit: app name, tagline, developer, category, package name, Android requirements, architecture, age rating, licence, price, and support, privacy and terms links. |
| **Versions** | One row per release with version number, date, file, size, SHA-256 and notes. Mark one as the latest. |
| **Automatic size and SHA-256** | Upload the APK to the Media Library and the plugin calculates the file size and SHA-256 for you. |
| **4 blocks** | Version picker and download, Version history, Checksum verifier and App details. |
| **Block Bindings** | Plain Paragraph, Heading, Button and Image blocks can show app data (source `appcave-kit/app`). Change the version once and every bound block follows. |
| **Structured data** | MobileApplication, FAQPage and BreadcrumbList JSON-LD. Prints MobileApplication only when an SEO plugin is active, so nothing is duplicated. |
| **Works without JavaScript** | The picker, the download button and the checksum verifier are plain forms that also work with scripts off. |
| **Private by design** | No cookies, no tracking, no outside services. |

## Screenshots

### Version picker and download
Visitors choose a version, and the button, details and checksum follow it. The latest version is marked **Recommended**.

| Light | Dark |
| --- | --- |
| ![Version picker, light mode](.github/screenshots/version-picker.png) | ![Version picker, dark mode](.github/screenshots/version-picker-dark.png) |

### Checksum verifier
Visitors paste the SHA-256 their phone shows and see straight away whether the file matches the official one.

![SHA-256 checksum verifier showing a match](.github/screenshots/checksum-verifier.png)

### App details
Version, size, release date, requirements and the official SHA-256 with a copy button.

![App details block with SHA-256 copy button](.github/screenshots/app-details.png)

### Version history
Every release with its date, size, changes and download link.

![Version history table](.github/screenshots/version-history.png)

### Settings screen
Enter the app and its versions in one place.

![AppCave Kit settings screen](.github/screenshots/settings.png)

## Blocks

| Block | Name | What it does |
| --- | --- | --- |
| Version picker and download | `appcave-kit/download-card` | Lets visitors choose a version of the app and download it. |
| Version history | `appcave-kit/version-list` | A table of every version with date, size, changes and download link. |
| Checksum verifier | `appcave-kit/checksum-verifier` | Checks a pasted SHA-256 against the official code of the chosen version. |
| App details | `appcave-kit/app-info` | File and app details with the official SHA-256 and a copy button. |

## Installation

**From WordPress (after approval):** Plugins → Add New Plugin → search for "AppCave Kit" → Install → Activate.

**From this repository:**

1. Download the release zip and upload it under Plugins → Add New Plugin → Upload Plugin.
2. Activate it and go to **Settings → AppCave Kit**.
3. Fill in the app details and add at least one version.
4. With the AppCave theme, the landing and download page patterns use your data automatically. With any other block theme, add the AppCave Kit blocks to a page.

## For developers

### Block Bindings keys

Bind any Paragraph, Heading or Button to the source `appcave-kit/app`:

```html
<!-- wp:paragraph {"metadata":{"bindings":{"content":{"source":"appcave-kit/app","args":{"key":"latestVersion"}}}}} -->
<p>2.4.1</p>
<!-- /wp:paragraph -->
```

Available keys: `appName`, `tagline`, `downloadTitle`, `developer`, `category`, `package`, `minOs`, `testedUpTo`, `architecture`, `ageRating`, `license`, `price`, `latestVersion`, `latestLabel`, `latestSize`, `latestDate`, `latestMonth`, `latestNote`, `latestUrl`, `latestFile`, `latestSha`, `downloadLabel`, `supportUrl`, `privacyUrl`, `termsUrl`. On an Image block, the binding shows the app icon.

### Filters and functions

| Hook / function | Use |
| --- | --- |
| `appcave_kit_can_upload_apk` | Who may upload `.apk` files (default: users who can manage options). |
| `appcave_kit_schema_types` | Which JSON-LD types are printed. Return an empty array to turn structured data off. |
| `appcave_kit_schema` | Change the JSON-LD output. |
| `appcave_kit_seo_plugin_active` | Tell the plugin whether an SEO plugin already prints this data. |
| `appcave_kit_is_ready()` | `true` when at least one version is set up. Themes use it to switch from demo copy to real data. |

### Compatible SEO plugins

When Yoast SEO, Rank Math, All in One SEO, SEOPress, The SEO Framework or Slim SEO is active, AppCave Kit prints only the MobileApplication node.

## Files you host

An APK file is an Android program. AppCave Kit lets administrators upload `.apk` files to the Media Library and never opens, runs or changes them. You're responsible for the files you offer, for having the right to distribute them, and for keeping them free of malware. Publishing the SHA-256 lets visitors check that their download is the file you published.

## Privacy

AppCave Kit collects no personal data, sets no cookies and contacts no outside service. The checksum check runs in the visitor's browser (or on your own server when JavaScript is off).

## Related

- [AppCave](https://github.com/mozi2wp/appcave): the free block theme for app landing pages, APK download pages and game hub sites.

## License

AppCave Kit is distributed under the [GNU General Public License v2 or later](https://www.gnu.org/licenses/gpl-2.0.html). © 2026 [Mozi2WP](https://profiles.wordpress.org/mozi2wp/)
