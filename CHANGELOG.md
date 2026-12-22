# Change history

## 1.0.9 - 2026-12-22

Clear profile permissions on uninstall and remove leftover assignments on a fresh install. Preserve assigned profiles during upgrades. Restore a missing Tools menu entry during admin startup.

## 1.0.8 - 2026-12-22

Rebuilt the report from version 1.0.4. The inventory includes disabled plugins and missing installation folders. The scanner skips linked directories and reads PHP tokens without running the files.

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
