---
title: Fresh installation
description: Download, directory permissions, setup wizard run and hardening after installation.
sidebar_position: 1
---

# Fresh installation

> Source: `README.md` (Installation), `setup/index.php`, `setup/inc/step6.inc.php`, `setup/inc/setup.func.inc.php`

Confirm the [system requirements](../requirements/index.md) first — PHP 8.5+, a MySQL 5.5+/MariaDB database, and at least one graphics library. For a prebuilt local stack, see [Docker installation](docker.md).

## Install steps

1. **Download and extract** a phpwcms release archive (releases ship `include/vendor/` prebuilt, so no Composer step is needed) into the web server document root. Installing from Git instead requires `composer install --no-dev --optimize-autoloader` under PHP 8.5; see [system requirements](../requirements/index.md) for the local vendor security backports that a vendor replacement removes.
2. **Configure the web server**: use the shipped templates — rename `_.htaccess` to `.htaccess` for Apache (the setup wizard offers to do this), adapt `nginx.conf` or `web.config`. Rewritten URLs need `mod_rewrite`/matching server rules; see [SEO settings](../administration/seo-settings.md).
3. **Set write permissions** for the web server user on:
   - `content/images/`, `content/rss/` and `content/pages/` (public assets)
   - `<storage_path>` (default `../phpwcms-storage`, outside the document root) and its `tmp/`, `cache/`, `log/`, `backup/` and `form/` subfolders — the wizard creates the tree with mode `0700`
   - `filearchive/` and `upload/`
   - `include/config/` (the wizard writes `conf.inc.php` and seeds the installation config files from `dist.*`)
   - `include/` (only when the optional mPDF addon is installed from the wizard checkbox; it extracts into `include/vendor-mpdf/`)
   - `template/` (and `template/template_lang/`)
   - `setup/setup.conf.inc.php` (the wizard's working config, chmod 666 if needed)
4. **Run the setup wizard**: open `https://your-domain.com/setup/` in the browser — see [Setup wizard](setup-wizard.md) for the seven steps including database creation, admin account, SMTP settings and the optional mPDF addon checkbox for frontend PDF export (`zip` extension and HTTPS access to github.com needed; a failed download is non-fatal). Reach the wizard over direct HTTPS: the setup cookie gets the `Secure` flag only when PHP itself sees the HTTPS request. Behind a TLS-terminating proxy, terminate TLS in PHP (or accept a setup session cookie without `Secure`).
5. **Finalize and harden** as below.

Ownership should stay with the user the web server runs as (or a shared group) so the wizard can write `include/config/conf.inc.php`, its installation config files, `.htaccess` and the content directories. When the PHP user differs from the owner (`mod_php` with `www-data`), the wizard creates private storage with `0770`/`0660` for the shared group.

The wizard writes `$phpwcms['storage_path']` and `$phpwcms['form_token_key']`. If the parent of the document root is not writable, enter an absolute path for the private storage in step 6 (Internal Paths & Storage Settings); the wizard blocks the install when the tree cannot be created or is not writable. Private storage never falls back into `content/`.

## Post-install hardening

The wizard's final step displays the required warning itself: **delete or secure the `setup` directory before using phpwcms in production.**

- Remove the whole `/setup/` directory, or block access to it at the web server level. Re-adding it later only for upgrades is the documented workflow — `setup/upgrade.php` is downloaded separately per [Updating](updating.md).
- If automated writing of `include/config/conf.inc.php` failed during setup, the wizard links `setup/get_conf_file.php`, which downloads `conf.inc.php` as an attachment; place it into `include/config/conf.inc.php`. Downloading the file once appends `$NO_ACCESS = true;` to `setup/setup.conf.inc.php`, which blocks further wizard access until the line is removed.
- Verify `include/config/conf.inc.php` is not served as plain text — the `_.htaccess` and shipped server configs block `include/`, dot-prefixed files, private `template/` subdirectories, non-entry PHP under `img/`, and PHP or alternate PHP extensions under `content/`, `upload/`, `filearchive/`, `picture/` and `template/`, with these browser-facing exceptions only: `include/inc_act/` (action endpoints), `include/inc_ext/ckeditor/`, `include/inc_module/*/template/` plus `api.shop.php`, `include/vendor/tinymce/`, `include/vendor/mklkj/tinymce-i18n/`, `img/cmsimage.php`, `img/random_image.php`, `img/mapimage.php`, `include/inc_tmpl/content/cnt51.open.php` and its map renderer `include/inc_tmpl/content/cnt51.map.php`. Keep those rules in place; dropping them either exposes internals or breaks the editor and the backend actions.
- Check `<storage_path>/cache/`, `<storage_path>/backup/` (created later by the updater with a deny-all `.htaccess`) and `filearchive/` listing behavior; deny direct directory listing for storage folders.
- Log into `login.php` with the admin account created in the wizard and change defaults as needed: [Users and usergroups](../administration/users-usergroups.md), [Cache and performance](../administration/cache-performance.md).
- Keep `template/` and `content/` under your own backup routine; the built-in [update engine](updating.md#in-app-system-update) backs up only on updates.

## Verify the install

- Frontend loads a default page on `https://your-domain.com/`; backend at `https://your-domain.com/login.php`. Layout templates and the shared default page layout are created in setup step 5 from the template set presets; all `bootstrap-5` layouts (`full`, `left`, `right`) are selected by default.
- Admin → phpinfo shows the expected PHP version and extensions ([Admin panel](../administration/admin-panel.md)).
- Uploading an image to the file center generates a thumbnail — confirms the [image engine](../administration/image-processing.md) works.

## Related

- [Setup wizard](setup-wizard.md)
- [Docker installation](docker.md)
- [Configuration file](config-file.md)