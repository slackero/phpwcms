---
title: Form
description: Builds a form from configurable fields, validates it, mails the result and can store it in the database.
sidebar_position: 25
---
# Form (content part 23)

> Source: `include/inc_lib/content/cnt23.readform.inc.php`, `include/inc_front/content/cnt23.article.inc.php`, `include/inc_tmpl/content/cnt23.inc.php`, `include/inc_lib/general.inc.php`

The general-purpose form builder, labeled `Form` in the backend. You add any number of fields, phpwcms renders them, validates the post and delivers the values as text or HTML mail to one or more recipients. Form tracking, spam protection, file uploads, a newsletter opt-in and double opt-in are built in.

## Purpose

One CP covers contact forms, feedback forms, "send a friend" forms and newsletter sign-up forms. Posts can additionally be stored as result sets that you download from the backend. The CP disables switching it to another type (`target_ctype` is set to 23 and disabled).

## Backend form

The dialog has five tabs (`include/inc_tmpl/content/cnt23.inc.php`).

> Source for the following three tables: Tab 1 and tab 2 fields, `include/inc_tmpl/content/cnt23.inc.php`.

| Field | Type | Default | Description |
| ----- | ---- | ------- | ----------- |
| Subject | select + text | *(empty)* | Mail subject. The select maps the subject onto a form field (`formfield_<name>`); its posted value is appended to the typed subject. Empty subject falls back to `Webform: <site domain>`. |
| Recipient | select + text | Email | `Email` plus addresses (`;`-separated, lowercased, validated) or one email-typed form field (`emailfield_<name>`); the field value becomes the recipient. Empty recipient falls back to `SMTP_FROM_EMAIL`. |
| Sender email | select + text | Email | Sender address: typed address, system `SMTP_FROM_EMAIL`, or an email field used at post time. |
| Sender name | select + text | Custom | Sender display name: typed, system `SMTP_FROM_NAME`, or a text field used at post time. |
| Send copy to | checkbox + select + text | off | Adds a copy of the mail. The select picks any text field whose value receives the copy at post time; the text field accepts static CC addresses (`;`-separated, validated). A `checkboxcopy` field lets the visitor decline the copy. |
| Recipient differs from sender | checkbox | off | Rejects the post when copy address equals a recipient address. |
| Startup text | textarea, Text/HTML | — | Shown above the form until it is posted. |
| On success | textarea, Text/HTML/Redirect | — | Response after a valid post; HTML is printed, Redirect jumps to the given URL. Field placeholders `{<field>}`, `{REMOTE_IP}`, the `[EMAIL_COPY]…[/EMAIL_COPY]` block (copy address, URL-encoded in redirect mode) and `{SITE}` (redirect mode only) are replaced. |
| On error | textarea, Text/HTML/Redirect | — | Same modes for a failed validation. |

### Form fields

> Source: field loop in `include/inc_tmpl/content/cnt23.inc.php` and `include/inc_lib/content/cnt23.readform.inc.php`.

Every field card carries: Type, Name, Label, S/C (`size`: size, select columns or min value), M/R (`max`: maxlength, textarea rows, select max or step), Required, Delete, Value, Placeholder, Error text, CSS class, CSS style, and Sort handle. Types, in select order:

`text`, `email`, `tel`, `url`, `number`, `date`, `time`, `color`, `range`, `textarea`, `special`, `hidden`, `password`, `selectemail`, `select`, `country`, `list`, `newsletter`, `checkbox`, `checkboxcopy`, `radio`, `upload`, `reCAPTCHA`, `Invisible reCAPTCHA`, `captcha`, `captcha image`, `math spam protect`, `send button`, `reset button`, `break`, `break text`.

Type-specific notes verifiable in code:

- `email` — validated with `is_valid_email()`; can act as recipient, sender or sender-name source.
- `special` — value is an INI-style list: `type=` (`MIX`, `INT`, `FLOAT`, `DEC`, `IDENT`, `STRING`, `DATE`, `A-Z`, `a-Z`, `a-z`, `0-9`, `WORD`, `LETTER+SPACE`, `PHONE`, `REGEX`), `default=`, `dateformat=` (default `Y-m-d`), `validatedateformat=`, `pattern=`; `default=NOW` fills the current date in date mode. `IDENT` compares posted value with the default.
- `select` / `selectemail` / `country` / `list` — one option per line, `OPTGROUP <label>` / `/OPTGROUP` group rows, `label-|-value` pairs; `value` is optional and defaults to `label`; a row ending in ` selected` preselects, an option value ending in ` -` renders an empty first option. `selectemail` encrypts posted values with `phpwcms_encrypt()`; `country` takes `lang=`, `default=`, `prepend=`, `first=` INI values and uses `list_country()`.
- `checkbox` / `radio` / `checkboxcopy` — one `label-|-value` pair per line; `value` is optional and defaults to `label`. `M/R` accepts `B3`, `B4`, `B5` to switch to Bootstrap form-check markup; multiple value lines build a group and post as array. Wrapper, input and label classes/attributes are configurable per template, see [Checkbox and radio markup](#checkbox-and-radio-markup).
- `newsletter` — value is an INI list: `all=`, `email_field=`, `name_field=` (`+`-joined field names), `sender_email=`, `sender_name=`, `url_subscribe=`, `url_unsubscribe=`, `double_optin=`, `optin_template=`, `subject=` and numeric subscription IDs (`<id>=<label>`). Requires a valid `email_field`. A newsletter field shows a `verifyemail` textarea as the opt-in mail template.
- `upload` — value INI list: `maxlength=`, `folder=` (optional subdirectory below `<storage_path>/form/`; absolute paths and `..` are rejected), `accept=` (replaces `exclude=`), `exclude=` (long script/config blocklist by default), `attachment=` (attach to mail instead of link), `text_no_upload=`. Files are renamed `<time>_<sanitized name>`; error text placeholders `{MAXLENGTH}`, `{FILESIZE}`, `{FILENAME}`, `{FILEEXT}`.
- `captcha` / `captcha image` — SPAF captcha (`img/captcha.php`). The backend disables adding a second `captcha`, `captcha image`, `math spam protect`, `reCAPTCHA`, invisible reCAPTCHA or `submit` row once one of each exists in the form.
- `math spam protect` — value INI list of operators text: `+`, `-`, `*`, `:`, `calc`; the question is randomized, the result is posted as MD5 hash of a salted calculation.
- `reCAPTCHA` — INI values `site_key=`, `secret_key=` (aliases `public_key=`, `private_key=`), `lang=`, `theme=`, `type=`, `size=`; missing keys fall back to user reCAPTCHA settings.
- `text`–`radio` single values and `textarea`/`list`/`checkbox` get a "Store in profile" select when "Store in profile" is on.
- Fields whose name, label, value, error and style all stay empty are dropped. Names are cleaned with `attribute_name_clean()`; `submit` and `reset` names get an `It` suffix; duplicate base names get numeric suffixes.
- Newsletter field row 5 also carries the opt-in mail template (`cform_field_verifyemail`).

### Checkbox and radio markup

> Source: `include/inc_front/content/cnt_functions/cnt23.func.inc.php` (`get_form_choice_markup()`)

Default markup depends on the `M/R` mode: plain fields use `form-checkbox`/`form-radiobutton` wrappers and `checkbox-inline`/`radio-inline` labels; `B3`–`B5` use Bootstrap `form-check`, `form-check-inline`, `form-check-input` and `form-check-label`. Override classes or add attributes per template in `$template_default['settings']['form_field_markup']` (`include/config/conf.template_default.inc.php`). The shipped `bootstrap-5` set defines both the plain and `_bs` checkbox/radio keys with `form-check`, `form-check-inline`, `form-check-input` and `form-check-label`, so plain and `B3`–`B5` fields render Bootstrap markup there. `bootstrap-6` uses `form-field` with `check`/`radio` inputs, `uikit` uses `uk-form-controls` with `uk-checkbox`/`uk-radio`, `bulma` uses `field`, `pico` styles semantic inputs, `plain` clears framework classes and `tailwind` supplies utility classes.

| Key | Meaning | Plain default | Bootstrap default |
| --- | ------- | ------------- | ----------------- |
| `wrapper` | wrapper `class` | `form-checkbox` / `form-radiobutton` | `form-check` |
| `wrapper_inline` | added when inline (or replaces `wrapper` if `wrapper_inline_replace` is `true`) | — | `form-check-inline` |
| `wrapper_inline_replace` | boolean; when `true`, `wrapper_inline` replaces `wrapper` instead of appending | `false` | `false` |
| `input` | input `class` | — | `form-check-input` |
| `input_attributes` | extra input attributes, inserted verbatim | — | — |
| `label` | label `class` | — | `form-check-label` |
| `label_inline` | label `class` when inline; falls back to `label` when empty | `checkbox-inline` / `radio-inline` | — |
| `label_attributes` | extra label attributes, inserted verbatim | — | — |
| `label_position` | `'wrap'` (input inside `<label>`) or `'after'` (input and `<label>` as siblings) | `'wrap'` | `'after'` (`B4`/`B5`), `'wrap'` (`B3`) |

Use the keys `checkbox`, `radio` for plain markup and `checkbox_bs`, `radio_bs` for `B3`–`B5`. Class values are HTML-escaped; `input_attributes` and `label_attributes` are inserted verbatim, so they must come from template configuration only — never from request or database input.

Limits: these settings apply template-wide, not per field. A field's `class` value is appended to the wrapper class (`form-check … your-class`); there are no per-field input, label or attribute overrides. `checkboxcopy` always renders a single input using the configured `checkbox` wrapper, input and label keys (not grouped as `<fieldset>`). Newsletter fields in `cnt23` reuse the `checkbox` / `checkbox_bs` keys, and `cnt12` newsletter subscriptions read `checkbox` (`wrapper`, `input`, `label`, `label_position`) plus `$template_default['classes']['newsletter-align-left']`, `newsletter-align-center` and `newsletter-align-right`.

Example Bootstrap switch in `B4` mode — applies to every `checkbox` field with `M/R = B4`:

```php
$template_default['settings']['form_field_markup']['checkbox_bs'] = array(
    'wrapper' => 'form-check form-switch',
    'input_attributes' => 'role="switch"',
);
```

### Other form element markup

> Source: `include/inc_front/content/cnt_functions/cnt23.func.inc.php` (`get_form_element_markup()`)

Default and extra attributes for the remaining elements are set per type with `class` and `attributes` keys in `$template_default['settings']['form_field_markup']`. An explicit field `class` value **replaces** the configured default class, while validation error classes are always appended without stripping default control classes; configured attributes are appended either way.

| Type key | Elements | Built-in default `class` |
| -------- | -------- | ------------------------ |
| `input` | text, email, tel, url, number, date, time, password, range, special, captcha, mathspam | — |
| `textarea` | textarea | — |
| `select` | select, selectemail, country | — |
| `list` | list (single or multiple select) | — |
| `upload` | upload | — |
| `submit` | submit button, submit image | — (plus the internal `phpwcms-recaptcha-class` when reCAPTCHA is active) |
| `reset` | reset button, reset image | — |
| `field_label` | `<label>`, `<legend>`, or non-labelable `<span>` | `form-label` |
| `field_wrapper` | field container `<div>`/`<fieldset>` in DIV layout (`labelpos = 3`) | `form-field` |
| `field_error` | inline field error and top error summary box (plus `cnt12` error text) | `form-error` |
| `field_success` | double-opt-in success message wrapper | `form-success` |
| `field_group` | spacing class added to field containers (`labelpos = 3` and `cnt12`) | — |
| `form` | extra `<form>` `attributes` (no default `data-bs-toggle` or `role`) | — |

In `labelpos` 0/1/3, field-level errors render inline (`<div id="<name>-error">` linked via `aria-describedby`), while the top summary block shows only errors not attached to a rendered field (e.g. spam or `checktofrom` errors). Table layouts (`labelpos = 0` / `1`) use `form-label-cell` and `form-field-cell` on `<td>` elements so framework `.form-field` rules do not disrupt table layout. Multi-choice groups (`checkbox`, `radio`, `newsletter`) render `<fieldset><legend>` in DIV mode, and non-labelable types use `<span>` instead of a dangling `<label for>`.

The shipped `bootstrap-5` set configures `input`, `textarea` and `upload` as `form-control`, `select` as `form-control form-select`, `list` as `form-select`, `submit` as `btn btn-primary`, and `reset` as `btn btn-secondary`; `bootstrap-6` maps controls to `form-control`, submit to `btn btn-solid theme-primary` and reset to `btn btn-outline theme-secondary`; `uikit` uses `uk-input`/`uk-textarea`/`uk-select` and `uk-button` classes; `bulma` uses `input`/`textarea` and `button` classes (clearing `select`/`list` so the native dropdown arrow remains visible); `pico` styles native controls semantically; `tailwind` uses utility classes and `plain` leaves classes empty for its stylesheet.

Class values are HTML-escaped. The `attributes` string is inserted verbatim (needed for `role="switch"`, `data-*`) and must come from template configuration only. Non-scalar config values are ignored.

Example — Bootstrap buttons and inputs:

```php
$template_default['settings']['form_field_markup']['input'] = array('class' => 'form-control');
$template_default['settings']['form_field_markup']['submit'] = array('class' => 'btn btn-primary');
$template_default['settings']['form_field_markup']['reset'] = array('class' => 'btn btn-secondary');
```

### Templates tab

| Field | Type | Default | Description |
| ----- | ---- | ------- | ----------- |
| Custom HTML | textarea, ACE | — | Full custom layout, active only when Label position is `Custom`. Placeholder menu offers `{<field>}`, `{ERROR:<field>}`, `{LABEL:<field>}`. |
| Recipient template | Text/HTML radio | Text | Mail body. Text keeps raw values; HTML html-escapes strings and links uploads instead of printing the URL. WYSIWYG editor in HTML mode. |
| PHP function | text | — | Callback for the recipient mail, called before sending with `($POST_savedb, $cnt_form, $mail)`. Stored names that are already callable get a `_Proof_` prefix. |
| Copy template | checkbox "same as recipient" + text/HTML | equal | Separate body for the copy mail. |

Custom HTML is stored exactly as typed (code editor, line breaks kept). Recipient and copy templates run through the editor cleanup described in [WYSIWYG HTML](03-wysiwyg-html.md): line breaks are kept, only trailing empty editor markup is removed.

### Result tab

| Field | Type | Default | Description |
| ----- | ---- | ------- | ----------- |
| Save results in DB | checkbox | off | Writes each successful post to `phpwcms_formresult`. |
| Store in profile | checkbox | off | Enables per-field "Store in profile" selects for frontend user data. |
| Disable form tracking | checkbox | off | Omits the form tracking token; recommended for "send a friend" forms. |
| Download button | button | — | Shown when results exist; opens `include/inc_act/act_export.php?…action=exportformresult&fid=<CP id>` with a CSRF token and prints the stored row count. |
| Delete button | button, administrators only | — | Shown when results exist; asks for confirmation and deletes all stored results of this form via `include/inc_act/act_formresults.php` (POST, CSRF token, admin-only). |
| Direct download | checkbox + 16-char key + reset/copy | off | Public export URL with `apikey` parameter; the key is regenerated server-side whenever it does not match `^[a-zA-Z0-9]{16}$`. |

> Source: result tab, `include/inc_act/act_export.php` and `include/inc_act/act_formresults.php`.

The default form settings (`subject`, `label_wrap` = `|:`, `error_class` = `error`, required mark `*`, `template_equal` = 1) come from the defaults block in `include/inc_tmpl/content/cnt23.inc.php`.

## Rendering

### Label position

Four modes selected in the fields tab; `0` = table rows label/field, `1` = table rows field only (label above), `3` = DIV-based modern markup, `2` = your custom template. Required fields get the required mark appended to the label and a `required` class; each row gets `form-type-<type>` and every whitespace-separated field class token prefixed with `ftc-` and HTML-escaped. The form element carries `id="phpwcmsForm<CP id>"`, any extra attributes from `$template_default['settings']['form_field_markup']['form']['attributes']` (none by default — no hard-coded `data-bs-toggle="validator"` or `role="form"`), `novalidate` when set, `enctype="multipart/form-data"` with an upload field, a hidden `cpID<CP id>` identity field, all hidden fields and the form tracking token; `anchor_off`/`anchor_name` control the form anchor.

### Custom HTML tags

| Tag | Meaning |
| --- | ------- |
| `{<field name>}` | The rendered field control. |
| `{LABEL:<field name>}` | The label text. |
| `{ERROR:<field name>}` | Field error text; empty when valid. |
| `[IF_ERROR:<name>]…[/IF_ERROR]` | Kept when that field failed validation. |
| `[ELSE_ERROR:<name>]…[/ELSE_ERROR]` | Kept when it passed. |
| `[IF_ERROR]…[/IF_ERROR]` `[ELSE_ERROR]…[/ELSE_ERROR]` | Overall validation state. |
| `data-recaptchainv-submit` | Rewritten to the invisible reCAPTCHA button attributes or stripped when the form has no invisible reCAPTCHA. |

Mail placeholders: `{<field>}`, `{FORM_URL}` (the page URL), `{REMOTE_IP}` (anonymized IP in GDPR mode), `{DATE:<format>}`. Unknown placeholders are stripped after replacement.

### Processing order

A post matching `cpID<id>` runs field validation, then your custom validate function (`function validate($POST_val, $fields, $CP id)`, returning `FALSE` fails the form), then spam tracking, then mail delivery in this order: double-opt-in mail (when configured, without sending the main mail) or copy mail, then recipient mail with attachments. Uploads are deleted when validation fails. On success the startup text is replaced by the success response; on error the error response plus per-field messages (`error_class`, default `error`) precede the form again.

## Storage

- Configuration and fields: `acontent_form`, serialized (max packet raised to 16 MB in `cnt23.sql.inc.php`).
- Stored results: `phpwcms_formresult` rows `formresult_pid`, `formresult_ip`, `formresult_content` (serialized field values plus upload file URLs; double opt-in adds `hash`). Export by `exportformresult` and `exportformresultdetail` in `include/inc_act/act_export.php`.
- Form tracking tokens: `phpwcms_formtracking` (`formtracking_hash` = MD5 of IP + salt + hour, `formtracking_ip`, `formtracking_sent`); see `getFormTrackingValue()` / `checkFormTrackingValue()` in `include/inc_lib/general.inc.php`. Not written in GDPR mode.
- Uploads land in `<storage_path>/form/`, plus the optional `folder=` subdirectory. The directory is created with mode `0700`; files are written with `0600`.
- Uploads are private: a link in the mail points at the signed controller `formfile.php?t=<token>`, not at a public file. The token is encrypted with `$phpwcms['form_token_key']` (falls back to `db_user` + `db_pass`, so changing the database user or password invalidates links in already-sent mail). Links mailed by versions before the private-storage split pointed at `content/form/` and no longer resolve.
- Newsletter opt-ins are inserted into `phpwcms_address` like the newsletter CP does.

## Related

- Newsletter subscription forms: see [Newsletter (cp 12)](27-newsletter-cp.md).
- [Core concepts](../general/concepts.md#rendering-model) explains how posts reach the CP renderer.