# Changelog

All notable changes to the phpwcms v1.9-dev branch are documented in this file.
This branch is the legacy line for PHP 7.4 and older installations; new features land on v1.10-dev.

## [Unreleased]

### Changed
- **Composer Dependencies:** `league/commonmark` 2.10.11 → 2.10.15, `netcarver/textile` 4.1.13 → 4.1.19. `netcarver/textile` 4.1.19 includes the fix for advisory PKSA-5ggd-r87z-3hk2. Constraints state the installed versions as caret ranges. `composer audit` is clean.

### Fixed
- **File manager subfolder paste (#410):** cut file IDs are passed to the folder listing again, so the paste action is rendered for subfolders; paste targets are validated server-side (root or an existing, non-trashed folder, and non-admins may only target their own folders).
- **File manager folder targets and bulk actions:** upload, folder creation/edit and file-move targets are validated instead of silently falling back to root; folder moves reject cycles. Bulk actions only affect file rows owned by the user unless the user is a full admin, file transfers require an existing active target user, and single-action ownership checks follow the same rule.
- **WYSIWYG plain textarea defaults (#411):** the plain-textarea path no longer reads an undefined `$wysiwyg_editor['id']`, and a literal value `0` is kept.

### Security
- **Textile quadratic backtracking advisory (GHSA-8cx9-2gr4-3qcj / PKSA-5ggd-r87z-3hk2, medium):** `netcarver/textile` 4.1.13 → 4.1.19 fixes quadratic backtracking in note reference link tag handling (affected versions ≤4.1.16).
- **Vendor backports for CVE-2026-111234 and CVE-2026-142188:** the shipped SimplePie 1.9.0 is patched locally to reject non-http(s) feed URLs in `File`, `Psr18Client` and `SimplePie::init()` instead of reading local paths, so redirects or feed discovery cannot expose files readable by the web server. The shipped HTMLPurifier 4.19.1 `URI.HostBlacklist` is patched to match host names case-insensitively. No fixed Composer releases exist yet; both changes follow the upstream SimplePie commits and HTMLPurifier PR #504. Backports are covered by `tests/core/test-vendor-security-patches.php` and must be re-applied after `composer update` or `composer install` replaces the vendor tree.
