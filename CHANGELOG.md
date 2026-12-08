# Changelog

All notable changes to the phpwcms v1.9-dev branch are documented in this file.
This branch is the legacy line for PHP 7.4 and older installations; new features land on v1.10-dev.

## [Unreleased]

### Fixed
- **Web server hardening browser paths:** Apache, nginx and IIS denied `include/inc_act/`, so backend actions posted to `include/inc_act/act_structure.php` and other action endpoints answered 404. `include/inc_act/` stays reachable again, while the private engine directories remain blocked. The `cnt51` file-list popup, its map renderer `cnt51.map.php`, module template assets and the shop `api.shop.php` are reachable; the shop API exemption is limited to one module directory, so a nested `api.shop.php` stays blocked. The shipped `_.htaccess` also denies PHP and alternate PHP extensions in `content/`, `upload/`, `filearchive/`, `picture/` and `template/`, matching `.htaccess`.
