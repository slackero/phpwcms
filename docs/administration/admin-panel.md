---
title: Admin panel
description: Backend administration entry points, system update panel, backups, phpinfo and maintenance actions.
sidebar_position: 1
---

# Admin panel

> Source: `phpwcms.php` (admin navigation, `do=admin` switch), `include/inc_tmpl/admin.update.tmpl.php`, `include/inc_lib/update/update.php`, `include/inc_lib/update/update.backup.php`, `include/inc_act/ajax_connector.php`, `include/inc_act/act_file.php`

The admin panel is the backend menu section **Admin**; the pages live under `phpwcms.php?do=admin` with a page ID (`p=`) each. It appears only to admin users, and each sub-page is additionally gated by a named permission. The full page map with page IDs and permission keys is documented in [Users and usergroups](users-usergroups.md) — see its [Admin panel reference](users-usergroups.md#admin-panel-reference) table. This page covers the entries without a dedicated page: System update, phpinfo, and the two maintenance actions.

## System update

Available to super admins (`usr_admin`) as **Admin → System Update**, page ID `p=18`. The panel is backed by the self-update engine in `include/inc_lib/update/update.php`; a standalone alternative and the full update paths are described in [Updating](../installation/updating.md).

The panel shows:

| Element | Behavior |
| ------- | -------- |
| Installed version | Version, release date and database revision (`r` value) of the current install. |
| Available version | Fetched from the GitHub releases API on first visit or via *Check for update*; the result is cached in the session. |
| Release notes | Rendered from the release body with a restricted Markdown subset (inline code, bold, http(s) links, lists); the text is HTML-escaped first. |
| Backup & update button | Starts an update run; requires CSRF token and POST. |
| Update history | Table of runs from the `phpwcms_update_log` database table with status badge and file count. |
| Rollback button | Offered per history row whenever a file backup exists — including rows stuck in `running`. |

A new run is blocked while database migrations are pending or failed (`phpwcms_revision_check_temp()`) and when the installed base version is `<= 2.0.0` — older installs must use [setup/upgrade.php](../installation/updating.md#standalone-upgrade-script) instead. If `$phpwcms['update_manifest_public_key']` is configured, the release manifest must also carry a valid Ed25519 signature (`.update-manifest.sig`).

### Backup handling

Before touching any file, the engine writes a run directory `<storage_path>/backup/<YYYY-MM-DD-HHMMSS>-<random>/`:

| Backup artifact | Content |
| --------------- | ------- |
| `database.sql.gz` | Gzipped dump (pure PHP, no `mysqldump`) of every table whose name starts with the configured table prefix: `DROP TABLE` + `CREATE TABLE` + row INSERTs per table. Written before the release zip is downloaded; a dump failure aborts the run. |
| `files/` | Mirror of every file the run will modify or delete, in document-root-relative paths. |
| `changed-files.txt` | Per-run report of added/modified/deleted files with sha256 hashes. |

The run directory gets a generated `.htaccess` (`Require all denied` / `Deny from all`). Free disk space below 10 MB aborts the update during preflight.

### Maintenance mode and rollback

While files are applied, a flag file `<storage_path>/tmp/update/maintenance.flag` marks maintenance mode; the flag auto-expires after 15 minutes (stale flags mean the frontend serves normally) and can be cleared with the panel's *Clear maintenance mode* button. On any apply failure the flag stays active so a broken state is not exposed.

Rollback restores the `files/` mirror of the chosen run, marks the run `rolled_back` in the log and removes the document-root `.update-manifest` so the next update treats the install as manifest-less.

## phpinfo

**Admin → phpinfo()** (`p=15`) embeds `phpinfo()` output as HTML under the backend header, reusing the generated CSS while overriding the default body styling. The navigation link shows only for super admins; the page itself requires any `adm` admin permission. Use it to verify PHP version, extensions (`intl`, `gd`, `imagick`, `curl`, ...), loaded INI values and environment variables on a live install — the same data the setup wizard checks, but read-only.

## Security check

**Admin → Security Check** (`p=20`, super admins only) scans the installed state, because the updater deliberately skips `content/`, `upload/`, `filearchive/`, `include/config/` and `setup/` (`phpwcms_update::SKIP_PATHS`). Those paths hold the per-directory `.htaccess` protectors, so an update cannot be relied on to create or refresh them.

The check (`include/inc_lib/security-check.inc.php`) reports one row per finding with a status:

- **OK** — nothing to do.
- **Warning** — informational or an accepted trade-off: legacy empty directory left behind, `filearchive/` direct downloads enabled, empty `form_token_key` (links fall back to `db_user` + `db_pass`), `setup/` still present.
- **Problem** — a path or file that must be fixed.

Checked: the private storage root and its `tmp/`, `cache/`, `log/`, `backup/`, `form/` (mode and writability), the legacy `content/{tmp,cache,log,backup,form}` directories (must be gone, denied, or hold only unmoved entries behind a deny file), the protector files for form uploads, cache, `include/config`, `upload`, `tests` and `filearchive`, the root server configuration (`content/(tmp|cache|log|backup|form)` deny markers in `.htaccess`, `_.htaccess`, `nginx.conf` or `web.config`), the form link secret and the presence of `setup/`.

*Repair safe findings* creates missing private directories with `0700` and writes the standard deny files (`0600`). It never deletes, moves or overwrites user entries — a legacy directory that still holds files stays listed as a problem with the count, so the administrator can move those files into `<storage_path>/` and remove the directory.

## Configuration

**System → Configuration** (`p=21`, super admins only) compares `include/config/conf.inc.php` with the shipped `include/config/dist.conf.inc.php` (`include/inc_lib/config-compare.inc.php`, `include/inc_tmpl/admin.configcompare.tmpl.php`):

- **Missing parameters** — assignments present in dist but missing from conf. One button inserts them after the nearest preceding parameter, copying dist comments and the conf line ending style.
- **No longer in the default file** — assignments only in conf, with a hint whether the quoted parameter name still appears in `include/`, `template/`, `setup/` or root PHP files (name match only, not proof). Selected lines are removed only when line-safe.
- **Values** — all editable settings in collapsible topic groups (database, site, paths, content, email, dashboard support, White Label Branding, plus the large default section split into URLs & aliases, language & charset, images & media, editor, cache, security & sessions, backend, output & rendering and content defaults). Boolean/`0`/`1` switches appear as toggles next to scalar values, keeping the `true`/`false` or `1`/`0` literal style. Fixed option lists render as selects (`image_library`, `wysiwyg_editor`, `mode_XHTML`, `header_XML`, `SMTP_*`, `sharpen_level`, `cnt_sort`, `session.cookie_samesite`, `lazy_loading`, `parse_html_mode`, `be_lang_parse` with `false`/`BBCode`/`BraceCode`); `php_timezone` is a timezone select grouped by continent. Secrets (`db_pass`, `admin_pass`, `SMTP_PASS`, `SMTP_CLIENT_SECRET`, `SMTP_REFRESH_TOKEN`, `form_token_key`, `whitelabel_key`) render as empty password fields; leaving one blank keeps the stored value, and `whitelabel_key` has a confirmed *Remove license* checkbox. Parameter hints come from `be_config_hint_*` translations in all backend languages (entity-encoded for `de`/`de-at`/`de-ch`); a customized `conf.inc.php` comment overrides the catalog text.
- **Send Test Email** — AJAX test message through the saved mail settings (`include/inc_act/ajax_connector.php`, action `config_test_mail`, 10-second per-session throttle), falling back to `admin_email` as sender address.

Database settings (`db_*`), `admin_user`/`admin_pass` and White Label Branding keys are protected from editing, toggling and automatic add/remove; only `whitelabel_key` stays editable so a license can be activated, and the remaining brand fields appear once the license is valid. Switch changes are applied only when the complete *Values* form is submitted; a partial POST without the `cc_switches_submitted` marker leaves all switches unchanged. Every write is syntax-checked, rejected when `conf.inc.php` changed since page load, backed up to `<storage_path>/backup/` (20 newest kept), written atomically and opcache-invalidated; a missing or unwritable backup directory aborts the write.

## Maintenance actions

Both entries render for every member of the `adm` admin group in the sidebar. Execution is additionally checked per request:

| Action | Implementation | Permission | Effect |
| ------ | -------------- | ---------- | ------ |
| Flush image cache | `include/inc_act/ajax_connector.php?action=flush_image_cache` (CSRF token required) | `adm` | Deletes every `jpg`, `png`, `gif`, `svg` and `webp` file in `content/images/` — the generated resized/cropped versions. Source files in the filestorage are untouched; images regenerate on the next request. Reports the deleted file count. |
| Move deleted files | `include/inc_act/act_file.php?movedeletedfiles=<user id>` with a confirm dialog | `adm` or `filedelete` | Finds file rows flagged `f_trash = 9` (deleted but not yet purged) and either deletes the stored file or moves it to `filearchive/can_be_deleted/`, then marks the row `f_trash = 8`. Which of the two happens is controlled by `trash_delete_files`. |

After *Move deleted files*, clean up `filearchive/can_be_deleted/` manually — phpwcms never deletes the directory itself. Also flush the image cache after changing [image settings](image-processing.md); otherwise stale resized files keep serving old dimensions.

## Related

- [Users and usergroups](users-usergroups.md) — page map and permission keys
- [Updating](../installation/updating.md) — update paths, revision chain, 1.x migration
- [Image processing](image-processing.md) — what the image cache contains
- [File storage](file-storage.md) — `trash_delete_files`, filearchive layout