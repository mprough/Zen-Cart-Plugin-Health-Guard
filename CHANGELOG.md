# Change history

## 1.1.1 - 2026-12-24

- Keep compile warnings from scanned PHP out of store logs during full and partial scans. Invalid PHP still appears in the report.
- Check executable code after a PHP closing tag terminates a namespace or import.

## 1.1.0 - 2026-12-23

- Keep HTML reports and JSON exports running when PHP rejects a manifest or catalog file. Identify the affected plugin, version and file.
- Keep legacy cast deprecations from scanned code out of the store log on PHP 8.5 and 8.6.
- Recognize declaration-only files with namespaces, imports and strict types. Check for executable code after declarations even when strings contain braces.
- Use 1.1.0 so stores comparing versions as text can see this update from earlier 1.0.x releases.

## 1.0.10 - 2026-12-23

- Limit supported versions to Zen Cart 2.1.x and 2.2.x with PHP 8.
- Skip unrelated folders, honor translated Tools labels and handle truncated PHP comments in catalog samples.
- Distinguish missing disabled versions from active ones. Identify affected plugins, report syntax errors once and avoid guessing dynamic manifest values.
- Recognize fully qualified guards and skip complete declaration-only files. Restore regression tests and link the support thread.

## 1.0.9 - 2026-12-22

Clear profile permissions on uninstall and remove leftover assignments on a fresh install. Preserve assigned profiles during upgrades. Restore a missing Tools menu entry during admin startup.

## 1.0.8 - 2026-12-22

Rebuilt the report from version 1.0.4. The inventory includes disabled plugins and missing installation folders. The scanner skips linked directories and reads PHP tokens without running the files.

## 1.0.7, 2026-12-21

- List Zen Cart 2.1.1 and 2.2.3 explicitly in the manifest and update the installer version.
- Add regression tests for local scans with missing, zero and positive plugin IDs. Scanner behavior is unchanged.

## 1.0.6, 2026-11-19

- Scan version directories for manifests and skip unrelated subdirectories. Continue reporting missing manifests in version directories.

## 1.0.5, 2026-11-01

- Extended support to Zen Cart 1.5.8 through 3.0.0 and PHP 7.4 through 8.5.
- Replaced PHP 8.0-only syntax and functions that stopped the report from loading on PHP 7.4.
- Fixed the JSON download button, which reloaded the page instead of exporting.
- Fixed a fatal error on non-English admins of Zen Cart 1.5.8 and 2.0.x.
- Stopped false world-writable findings on Windows servers.
- Added installed plugins whose whole folder is gone to the report, and showed disabled plugins as disabled.
- Reported symbolic links at the plugin and version directory levels, not only inside a version.
- Reported manifests with a PHP syntax error. Read double-quoted manifests correctly and ignored comments.
- Recognized spaced `IS_ADMIN_FLAG` guards, guards after long file headers, and endpoints that build the `application_top.php` path. Text inside comments no longer counts as a guard.
- Made the Tools-menu repair work on every release, and let a translated menu label override the English one.
- Removed the absolute server path from the JSON report.
- Added the `IS_ADMIN_FLAG` guard before the admin page's first include, and removed the hard-coded version from its class path.

## 1.0.4, 2026-10-21

- Advance the patch version for resubmission to the migrated Zen Cart plugin repository.
- Retain official plugin ID 2457; the forum release number is not the plugin ID.
- Prepare the distribution ZIP with one current version directory and one readable manifest.
- Check manifest ID and version consistency during release validation.

## 1.0.3, 2026-09-08

- Recognized intentional catalog endpoints that explicitly load Zen Cart's `includes/application_top.php` as bootstrapped entry points.
- Continued reporting unguarded internal catalog PHP files and added regression coverage for both cases.

## 1.0.2, 2026-09-08

- Stopped direct-access guard warnings for catalog language files, including `includes/languages/*/extra_definitions`, because those files contain definitions rather than standalone storefront behavior.
- Added a regression test for an unguarded language-definition file.

## 1.0.1, 2026-09-08

- Fixed an admin fatal error caused by reusing Zen Cart's `$installedPlugins` bootstrap variable for scanner inventory data.
- Preserved an existing Tools-menu registration and its permissions during upgrades.

## 1.0.0, 2026-09-05

- Initial release.
- Added a read-only Plugin Manager package inventory and findings dashboard.
- Added checks for retained versions, manifests, file permissions, symbolic links, sensitive files, and missing PHP direct-access guards.
- Added PHP, Zen Cart, OPcache, and realpath-cache diagnostics.
- Added JSON report export and self-repairing Tools-menu registration.
