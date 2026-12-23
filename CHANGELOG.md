# Changelog

All notable changes to the phpwcms v1.9-dev branch are documented in this file.
This branch is the legacy line for PHP 7.4 and older installations; new features land on v1.10-dev.

## [Unreleased]

### Changed
- **Composer Dependencies:** `league/commonmark` 2.10.15 → 2.11.1; constraint lifted to `^2.11.1`. CommonMark 2.11.1 fixes advisory GHSA-3jp3-hwvj-8g9p / PKSA-pfdn-kcbw-n4m7 (medium; affected >=2.6.0,<2.11.1); `composer audit` is clean.
