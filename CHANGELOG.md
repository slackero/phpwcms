# Changelog

All notable changes to the phpwcms v1.9-dev branch are documented in this file.
This branch is the legacy line for PHP 7.4 and older installations; new features land on v1.10-dev.

## [Unreleased]

### Changed
- **Composer Dependencies:** `league/commonmark` 2.11.1 → 2.13.0, `netcarver/textile` 4.1.19 → 4.1.20, `phpmailer/phpmailer` 7.5.0 → 7.5.3 and transitive `nette/utils` 3.2.10 → 3.2.11. Constraints state the installed versions as caret ranges. Fixes advisories PKSA-xfng-ksst-nh51 / GHSA-5gh6-chcf-gvwv (CommonMark Embed fetching, medium), PKSA-pw3p-wnwk-mfk3 / GHSA-p23h-7qxh-jj2j (PHPMailer `base64EncodeWrapMB()`, medium) and PKSA-n1cr-865k-z8y6 / GHSA-hccp-p4jh-xqp3 (nette/utils `webalize()`, low); `composer audit` is clean.
- **Composer Dependencies:** `league/commonmark` 2.10.15 → 2.11.1; constraint lifted to `^2.11.1`. CommonMark 2.11.1 fixes advisory GHSA-3jp3-hwvj-8g9p / PKSA-pfdn-kcbw-n4m7 (medium; affected >=2.6.0,<2.11.1); `composer audit` is clean.
