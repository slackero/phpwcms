# Inline-Editor für Abschnitts-Vorlagen (ACE)

Stand: 2026-11-29 · Eigene, nicht in den phpwcms-Kern eingecheckte Backend-Erweiterung.

## Zweck

Die Datei-Vorlagen eines Inhaltsabschnitts, einer Artikel-Vorlage (Listing/Detail) oder eines
Modul-Content-Parts (Glossar, Shop) lassen sich direkt im Backend bearbeiten, anlegen,
duplizieren und löschen – mit dem im System bereits vorhandenen ACE-Editor. Ein Download per
FTP, lokales Bearbeiten und erneutes Hochladen ist dafür nicht mehr nötig.

## Funktionen

Unterhalb des jeweiligen „Vorlage"-Dropdowns stehen vier Links (nur für Backend-Admins sichtbar,
`$_SESSION["wcs_user_admin"]`):

1. **„ausgewählte Vorlage bearbeiten"**
   Lädt den Code der aktuell im Dropdown gewählten Datei per Fetch/AJAX in eine ACE-Editor-Zeile
   direkt unter dem Dropdown. Gespeichert wird über die normalen Formular-Buttons: *Aktualisieren*
   speichert und hält den Editor offen (mit dem gespeicherten Inhalt neu befüllt), *Sichern*
   speichert und schließt die Bearbeitung. Wechselt man die Vorlage im Dropdown, lädt der Editor
   automatisch den Code der neuen Auswahl nach; bei „Standard" schließt er sich. Ein eigener
   „Editor schließen"-Link im Hinweisbanner schließt ihn jederzeit ohne zu speichern. Ist
   „Standard" gewählt, zeigt der Link einen Hinweis, dass dafür zuerst ein Duplikat erstellt
   werden muss. Die Editor-Höhe ist per Maus frei ziehbar (`resize: vertical`, ab 320px, minimal
   120px, ohne Maximalhöhe).

2. **„Vorlage erstellen"**
   Fragt über das Eingabe-Modal `bsPrompt()` nach einem Namen und legt eine leere Datei mit der
   Standard-Endung im Vorlagen-Verzeichnis des jeweiligen Typs an. Nach Erfolg wird die neue Datei
   automatisch ins Dropdown eingefügt, ausgewählt und im Editor geöffnet.

3. **„Vorlage duplizieren"**
   Fragt über `bsPrompt()` nach einem Namen für die Kopie (Vorschlag: `<Name>-kopie`). Funktioniert
   auch für „Standard": dafür wird die passende Datei aus `template/inc_default/` bzw. die
   modul-/typspezifische Standarddatei als Quelle verwendet (sofern vorhanden, siehe Tabelle
   unten). Bricht mit Fehlermeldung ab, falls der Zielname bereits existiert.

4. **„Vorlage löschen"**
   Prüft bei Typen mit zuverlässiger Verwendungsprüfung zuerst über die Aktion `cntusage`, ob die
   Vorlage noch verwendet wird, und zeigt dann entweder die Liste der Fundstellen (Artikeltitel
   als Link + Abschnitts-ID) oder die normale Löschbestätigung. Bei Typen ohne zuverlässige
   Prüfung (siehe Tabelle) erscheint stattdessen direkt ein Warnhinweis, dass die Verwendung nicht
   automatisch geprüft werden kann. „Standard" kann nicht gelöscht werden. Die serverseitige
   Löschaktion (`cntdelete`) prüft bei den Typen mit zuverlässiger Prüfung zusätzlich unmittelbar
   vor dem `unlink()` erneut, ob die Vorlage inzwischen anderswo in Verwendung genommen wurde.

### Eingabe-Modal `bsPrompt()`

`bsPrompt(type, message, defaultValue, callback, …)` in `include/inc_js/phpwcms.js` ist das
Pendant zu `bsConfirm()`/`bsAlert()` für Texteingaben: gleiches Bootstrap-Modal, gleiches
Icon-/Farbschema je `type`, zusätzlich ein Textfeld (Enter bestätigt, Autofokus beim Öffnen).
`bsAlert()` hat einen dritten Parameter `rawHtml`: ist er `true`, wird die übergebene Nachricht
unverändert als HTML eingefügt (für die Verwendungsliste beim Löschen), sonst wie gewohnt als
Text escaped.

## Unterstützte Vorlagen-Typen

| Typ-ID | Bezeichnung | Verzeichnis | Dropdown-Feld | Verwendungsprüfung |
|---|---|---|---|---|
| 0 | Einfacher Text | `plaintext` | `template` | zuverlässig |
| 1 | Bild + Text | `imagetext` | `template` | zuverlässig |
| 2 | Bilder | `imagetable` | `template` | zuverlässig |
| 3 | Link per E-Mail | `linkemail` | `template` | zuverlässig |
| 4 | Aufzählung | `bulletlist` | `template` | zuverlässig |
| 5 | Linkliste | `linklist` | `template` | zuverlässig |
| 6 | HTML | `html` | `template` | zuverlässig |
| 7 | Dateiliste | `filelist` | `cfile_template` | zuverlässig |
| 8 | Teaser/Artikellink | `teaser` | `calink_template` | nicht zuverlässig |
| 9 | Multimedia | `multimedia` | `template` | zuverlässig |
| 11 | Code | `code` | `template` | zuverlässig |
| 13 | Suche | `search` | `template` | zuverlässig |
| 14 | WYSIWYG HTML | `wysiwyg` | `template` | zuverlässig |
| 18 | Gästebuch/Kommentar | `guestbook` | `cguestbook_template` | nicht zuverlässig |
| 22 | RSS Feed | `rssfeed` | `crss_template` | nicht zuverlässig |
| 25 | Flash-/Mediaplayer | `flashplayer` | `fmp_template` | zuverlässig |
| 26 | Kochrezept | `recipe` | `recipe_template` | nicht zuverlässig |
| 27 | FAQ | `faq` | `faq_template` | nicht zuverlässig |
| 28 | Frontend-Login | `felogin` | `template` | zuverlässig |
| 29 | Bilder `<div>` | `images` | `template` | zuverlässig |
| 31 | Bilder speziell | `imagespecial` | `template` | zuverlässig |
| 32 | Register (Tabs) | `tabs` | `template` | zuverlässig |
| 33 | News | `news` | `template` | zuverlässig |
| 50 | Bilderwechsel | `reference` | `creference_tmpl` | nicht zuverlässig |
| 51 | Karte | `map` | `cmap_template` | nicht zuverlässig |
| 60 | Custom Content-Part | `custom` bzw. `custom/<cpt_key>` | `template` (geteilt) | zuverlässig |
| 30 | Plug-in: Glossar | `module/glossary` | `glossary_template` | nicht zuverlässig |
| 30 | Plug-in: Shop Produkte | `module/shop` | `shop_template` | nicht zuverlässig |

Zusätzlich, unabhängig von einzelnen Inhaltsabschnitten: die Artikel-Vorlagen „Listing"
(`article_tmpllist`, Verzeichnis `inc_cntpart/articlesummary/list/`) und „Detail"
(`article_tmplfull`, Verzeichnis `inc_cntpart/articlesummary/article/`), bearbeitbar im Reiter
„Artikeleigenschaften". Beide teilen sich einen gemeinsamen Editor (siehe Architektur unten);
Verwendungsprüfung ebenfalls nicht zuverlässig möglich.

„Standard" (keine Datei ausgewählt) kann bei keinem Typ gelöscht werden. Für „Vorlage
duplizieren" im „Standard"-Fall gibt es nicht bei jedem Typ eine feste Quelldatei: ohne
passende `inc_default/*.tmpl`-Datei (`linkemail`, `felogin`, `recipe`, `faq`, `map`) bzw. ohne
feste Standarddatei im Modul (Shop) meldet die Aktion `source_missing`. Glossar hat eine feste
Standarddatei (`template/default/default.tmpl` im Modul-Verzeichnis).

## Architektur

Die komplette UI (4 Links + ACE-Editor-Zeile + Lade-/Erstell-/Duplizier-/Lösch-/
Verwendungsprüfungs-Logik) liegt in drei parametrisierten, gemeinsam genutzten Funktionen in
`include/inc_lib/general.inc.php`:

- `render_cnt_template_editor_links($dir, $usage_reliable, $field_id, $default_value, $label, $wrapper_class)`
  – die 4 Links. `$usage_reliable = false` markiert Typen ohne automatische Verwendungsprüfung
  (Warnhinweis statt `cntusage`-Check beim Löschen).
- `render_cnt_template_editor_panel($dir, $current_file, $field_id, $split, $default_value, $label, $extra_targets)`
  – die ACE-Editor-Zeile samt JS. `$split = true` für Typ 60 (Dropdown-Wert enthält
  `<cpt_key>/<datei>`). `$extra_targets` erlaubt mehrere Vorlagen-Ziele auf einen gemeinsamen
  Editor zu lenken (genutzt von den beiden Artikel-Vorlagen).
- `cnt_template_editor_save($dir, $post_field, $split, $default_value, $extra_targets)` –
  speichert den bearbeiteten Inhalt zurück in die Datei; liest den POST-Wert eigenständig,
  unabhängig davon, wie der jeweilige Typ den Vorlagennamen sonst in `$content` ablegt.

Das Verdrahten im JavaScript läuft über Daten-Attribute (`data-tmpl-dir`, `data-tmpl-field-id`,
`data-tmpl-default-value`, `data-tmpl-label`, `data-usage-reliable`) und
`document.querySelectorAll('[data-tmpl-group]')` – jede Link-Gruppe bindet sich selbst an den
zugehörigen Editor.

**Typ 60 (Custom Content-Part):** Die 4 Links hängen direkt am vorhandenen „Vorlage"-Feld. Der
Dropdown-Wert kodiert bei einem Unterverzeichnis-Treffer `<cpt_key>/<datei>`. `cnt_tmpl_split_value()`
zerlegt diesen Wert serverseitig (und `splitDirFile()` im JS clientseitig) in Verzeichnis +
reinen Dateinamen, bevor der Dateiname durch `sanitize_template_name()` läuft (die keine
Schrägstriche zulässt). `cnt_tmpl_custom_dir_valid()`/`cnt_tmpl_custom_match_value()` validieren
das dynamische `custom/<cpt_key>`-Verzeichnis. „Vorlage erstellen" legt neue Dateien immer im
gemeinsamen `inc_cntpart/custom/`-Wurzelverzeichnis an; Bearbeiten/Duplizieren/Löschen folgen dem
Verzeichnis der aktuell gewählten Datei.

**Modul-Content-Parts (Glossar, Shop):** Beide sind Typ 30, unterschieden über die Spalte
`acontent_module`; ihr gewählter Vorlagenname steckt im serialisierten `acontent_form`-Feld, nicht
in `acontent_template` (daher keine zuverlässige Verwendungsprüfung möglich, wie bei den anderen
so markierten Typen). Ihre Vorlagen liegen nicht unter `template/inc_cntpart/<dir>/`, sondern im
jeweiligen Modul-Ordner selbst (`include/inc_module/mod_glossary/template/`,
`include/inc_module/mod_shop/template/`). `cnt_tmpl_module_base($dir)` löst `module/glossary`/
`module/shop` auf den jeweiligen Modul-Ordner auf – unabhängig von `$phpwcms['modules']`, da der
schlanke AJAX-Bootstrap in `ajax_template.php` die Modul-Registrierung (`modules.check.inc.php`)
nicht lädt. `cnt_tmpl_module_default_src($dir)` liefert die „Standard"-Quelldatei beim
Duplizieren (nur für Glossar vorhanden).

**Artikel-Vorlagen (Listing/Detail):** Teilen sich einen Editor statt zweier gleichzeitiger
Instanzen. Welche der beiden gerade offen ist, zeigt eine Beschriftung im Hinweisbanner neben dem
Dateinamen. Wechselt man das Dropdown der gerade *nicht* offenen Vorlage, bleibt der Editor
unverändert. „Standard" ist hier kein leerer Wert, sondern der Options-Wert `"default"`. Das
„Editor bleibt nach Aktualisieren offen"-Verhalten merkt sich zusätzlich, welche der beiden
Vorlagen offen war (`tmpl_edit_field`-Parameter, befüllt aus dem Feld
`cnt_template_active_field`).

## Sicherheitsmodell

- Alle Aktionen in `ajax_template.php` prüfen `$_SESSION["wcs_user_admin"]`.
- Verzeichnis-Whitelist je Aktion statt freiem Pfad – kein beliebiges Verzeichnis ansprechbar.
- Dateinamen laufen durch `sanitize_template_name()` (verhindert Pfad-Traversal).
- Zusätzliche Pfad-Containment-Prüfung über `path_is_within()`.
- `cntduplicate` erlaubt für „Standard" nur fest einprogrammierte Quellen
  (`$cnt_tmpl_default_src` bzw. `cnt_tmpl_module_default_src()`) – kein benutzergesteuerter Pfad.
- Lese-/Schreib-/Löschaktionen laufen über GET + `csrftoken`.
- `cntusage` liest nur, schreibt/löscht nichts – reine Information für die UI.
- Löschen prüft client- und serverseitig auf aktive Referenzen (bei Typen mit zuverlässiger
  Prüfung); bei den übrigen Typen übernimmt ein Warnhinweis mit manueller Bestätigung diese
  Rolle anstelle der automatischen Prüfung.

## Bekannte Einschränkungen

- Löschen ist endgültig – kein Papierkorb/Undo für gelöschte Vorlagendateien.
- Keine Versionierung/History der Vorlagen-Änderungen; „Duplizieren" ist die einzige Absicherung
  gegen Datenverlust.
- Bei Typen ohne zuverlässige Verwendungsprüfung (siehe Tabelle) verhindert das System das
  Löschen einer noch verwendeten Vorlage nicht automatisch – das liegt beim Warnhinweis in der
  Verantwortung des Admins.
- `include/inc_js/phpwcms.min.js` muss nach Änderungen an `phpwcms.js` manuell neu gebaut werden
  (`npm run build:js`); es gibt keinen automatischen Rebuild-Schritt.
- Verlässt man den ACE-Editor-Vollbildmodus nach manueller Höhenanpassung, fällt die Höhe auf
  automatisches Mitwachsen zurück statt die gezogene Höhe zu behalten.
- Die Wechselwirkung mit Custom Fields (`cnt_fieldgroup_templates`) bei gleichzeitig zugeordneten
  Feldgruppen ist nicht gesondert geprüft.
- Die Übersetzungen der `be_cnt_template_*`-Sprachschlüssel außerhalb von Deutsch und Englisch
  sind maschinell erstellt und nicht von Muttersprachlern geprüft.
- Es existiert für diese Erweiterung kein automatischer Mechanismus für künftige, selbst
  hinzugefügte Module – jedes weitere Modul braucht denselben manuellen Eintrag wie Glossar/Shop
  (Modul-Key in `cnt_tmpl_module_base()`, Dir-String in den Whitelists von `ajax_template.php`,
  zwei Zeilen in dessen `cnt.form.php`/`cnt.post.php`).

## Geänderte / neue Dateien

| Datei | Beschreibung |
|---|---|
| `include/inc_act/ajax_template.php` | AJAX-Endpunkt mit den Aktionen `cntform` (laden), `cntduplicate` (duplizieren, inkl. „Standard"-Quelle), `cntcreate` (neue leere Vorlage), `cntusage` (Verwendungs-Check), `cntdelete` (löschen); Verzeichnis-Whitelists je Aktion. |
| `include/inc_lib/general.inc.php` | Gemeinsame Helper-Funktionen: `render_cnt_template_editor_links()`, `render_cnt_template_editor_panel()`, `cnt_template_editor_save()`, `cnt_tmpl_custom_dir_valid()`, `cnt_tmpl_custom_match_value()`, `cnt_tmpl_split_value()`, `cnt_tmpl_module_base()`, `cnt_tmpl_module_default_src()`. |
| `include/inc_tmpl/content/cnt{0,1,2,3,4,5,6,7,8,9,11,13,14,18,22,25,26,27,28,29,31,32,33,50,51,60}.inc.php` | Je ein Aufruf von `render_cnt_template_editor_links()` + `render_cnt_template_editor_panel()` am „Vorlage"-Dropdown des jeweiligen Abschnittstyps. |
| `include/inc_lib/content/cnt{0,1,2,3,4,5,6,7,8,9,11,13,14,18,22,25,26,27,28,29,31,32,33,50,51,60}.readform.inc.php` | Je ein Aufruf von `cnt_template_editor_save()` beim Speichern des jeweiligen Abschnitts. |
| `include/inc_module/mod_glossary/inc/cnt.form.php` | Editor-Links + Panel am `glossary_template`-Dropdown (`module/glossary`). |
| `include/inc_module/mod_glossary/inc/cnt.post.php` | Aufruf von `cnt_template_editor_save('module/glossary', 'glossary_template')`. |
| `include/inc_module/mod_shop/inc/cnt.form.php` | Editor-Links + Panel am `shop_template`-Dropdown (`module/shop`). |
| `include/inc_module/mod_shop/inc/cnt.post.php` | Aufruf von `cnt_template_editor_save('module/shop', 'shop_template')`. |
| `include/inc_tmpl/article.editsummary.tmpl.php` | Editor-Links an beiden Artikel-Vorlagen-Dropdowns (`article_tmpllist`/`article_tmplfull`) plus ein gemeinsames Panel für beide (`$extra_targets`). |
| `include/inc_lib/article.editcontent.inc.php` | Aufruf von `cnt_template_editor_save()` für die Artikel-Vorlagen; Redirect-Parameter `tmpl_edit`/`tmpl_edit_field`, damit der Editor nach „Aktualisieren" (Abschnitt oder Artikel-Vorlage) geöffnet bleibt. |
| `include/inc_js/phpwcms.js` | Neue Funktion `bsPrompt()` (Eingabe-Modal im Stil von `bsConfirm()`); `bsAlert()` um Parameter `rawHtml` erweitert. |
| `include/inc_js/phpwcms.min.js` | Aus `phpwcms.js` gebaute, vom Backend tatsächlich geladene Datei. |
| `include/inc_lang/backend/*/lang.inc.php` (alle 47 Sprachen) | Sprachschlüssel `be_cnt_template_*` (siehe unten). |

Sprachschlüssel (in allen 47 Backend-Sprachen vorhanden): `be_cnt_template_edit`,
`be_cnt_template_create`, `be_cnt_template_duplicate`, `be_cnt_template_delete`,
`be_cnt_template_edit_hint`, `be_cnt_template_edit_close`, `be_cnt_template_edit_none`,
`be_cnt_template_edit_error`, `be_cnt_template_edit_standard`, `be_cnt_template_create_prompt`,
`be_cnt_template_create_error`, `be_cnt_template_duplicate_prompt`,
`be_cnt_template_duplicate_error`, `be_cnt_template_duplicate_exists`,
`be_cnt_template_duplicate_invalid`, `be_cnt_template_delete_confirm`,
`be_cnt_template_delete_confirm_unverified`, `be_cnt_template_delete_error`,
`be_cnt_template_delete_inuse`, `be_cnt_template_delete_inuse_section`,
`be_cnt_template_delete_standard`.

Das CSS für die Editor-Größenänderung liegt als `<style>`-Block direkt in `cnt14.inc.php`
(scoped auf `#cnt-template-edit-wrap`), nicht in `phpwcms.css`/`backend.min.css`.

## Build-Hinweis

Das Backend lädt nicht `include/inc_js/phpwcms.js` direkt, sondern die daraus minifizierte
`include/inc_js/phpwcms.min.js`. Nach jeder Änderung an `phpwcms.js` muss diese neu gebaut
werden, sonst wirkt sich die Änderung im Backend nicht aus:

```
npm run build:js
```

(nutzt Terser-Minify mit `{ compress: true, mangle: true }`, siehe `include/build/build-js.js`.)

---

# English version

# Inline editor for content-part templates (ACE)

As of: 2026-11-29 · Custom backend extension, not checked into phpwcms core.

## Purpose

The file templates of a content part, an article template (listing/detail), or a module content
part (glossary, shop) can be edited, created, duplicated and deleted directly in the backend,
using the ACE editor already present in the system. No more downloading via FTP, editing locally
and re-uploading.

## Functions

Below the respective "template" dropdown, four links are shown (visible to backend admins only,
`$_SESSION["wcs_user_admin"]`):

1. **"edit selected template"**
   Loads the code of the currently selected file via fetch/AJAX into an ACE editor row right
   below the dropdown. Saving goes through the normal form buttons: *Update* saves and keeps the
   editor open (refilled with the saved content), *Save* saves and leaves editing. Switching the
   dropdown selection reloads the editor with the new file automatically; selecting "default"
   closes it. A "close editor" link in the banner closes it at any time without saving. If
   "default" is selected, the link shows a message that a duplicate must be created first. The
   editor's height is freely resizable by mouse (`resize: vertical`, starting at 320px, minimum
   120px, no maximum height).

2. **"create template"**
   Asks for a name via the input modal `bsPrompt()` and creates an empty file with the default
   extension in the type's template directory. On success, the new file is added to the dropdown,
   selected and opened in the editor.

3. **"duplicate template"**
   Asks for a name for the copy via `bsPrompt()` (suggested: `<name>-copy`). Also works for
   "default": the matching file from `template/inc_default/`, or the module-/type-specific
   default file, is used as the source (where one exists, see table below). Aborts with an error
   if the target name already exists.

4. **"delete template"**
   For types with a reliable usage check, first checks via the `cntusage` action whether the
   template is still in use, then shows either the list of matches (article title as a link +
   content part ID) or the normal delete confirmation. For types without a reliable check (see
   table), a warning is shown directly instead, stating that usage cannot be checked
   automatically. "default" cannot be deleted. For types with a reliable check, the server-side
   delete action (`cntdelete`) also re-checks immediately before the `unlink()` call, in case the
   template was put into use elsewhere in the meantime.

### Input modal `bsPrompt()`

`bsPrompt(type, message, defaultValue, callback, …)` in `include/inc_js/phpwcms.js` is the
counterpart to `bsConfirm()`/`bsAlert()` for text input: same Bootstrap modal, same icon/color
scheme per `type`, plus a text field (Enter confirms, auto-focused on open). `bsAlert()` has a
third parameter `rawHtml`: when `true`, the message is inserted as HTML unchanged (used for the
usage list on delete), otherwise it is escaped as plain text as usual.

## Supported template types

| Type ID | Name | Directory | Dropdown field | Usage check |
|---|---|---|---|---|
| 0 | Plain text | `plaintext` | `template` | reliable |
| 1 | Image + text | `imagetext` | `template` | reliable |
| 2 | Images | `imagetable` | `template` | reliable |
| 3 | Link by e-mail | `linkemail` | `template` | reliable |
| 4 | Bullet list | `bulletlist` | `template` | reliable |
| 5 | Link list | `linklist` | `template` | reliable |
| 6 | HTML | `html` | `template` | reliable |
| 7 | File list | `filelist` | `cfile_template` | reliable |
| 8 | Teaser/article link | `teaser` | `calink_template` | unreliable |
| 9 | Multimedia | `multimedia` | `template` | reliable |
| 11 | Code | `code` | `template` | reliable |
| 13 | Search | `search` | `template` | reliable |
| 14 | WYSIWYG HTML | `wysiwyg` | `template` | reliable |
| 18 | Guestbook/comment | `guestbook` | `cguestbook_template` | unreliable |
| 22 | RSS feed | `rssfeed` | `crss_template` | unreliable |
| 25 | Flash/media player | `flashplayer` | `fmp_template` | reliable |
| 26 | Recipe | `recipe` | `recipe_template` | unreliable |
| 27 | FAQ | `faq` | `faq_template` | unreliable |
| 28 | Frontend login | `felogin` | `template` | reliable |
| 29 | Images `<div>` | `images` | `template` | reliable |
| 31 | Images special | `imagespecial` | `template` | reliable |
| 32 | Tabs | `tabs` | `template` | reliable |
| 33 | News | `news` | `template` | reliable |
| 50 | Reference/image swap | `reference` | `creference_tmpl` | unreliable |
| 51 | Map | `map` | `cmap_template` | unreliable |
| 60 | Custom content part | `custom` or `custom/<cpt_key>` | `template` (shared) | reliable |
| 30 | Plug-in: Glossary | `module/glossary` | `glossary_template` | unreliable |
| 30 | Plug-in: Shop products | `module/shop` | `shop_template` | unreliable |

Additionally, independent of individual content parts: the article templates "listing"
(`article_tmpllist`, directory `inc_cntpart/articlesummary/list/`) and "detail"
(`article_tmplfull`, directory `inc_cntpart/articlesummary/article/`), editable under the
"Article properties" tab. Both share one editor (see Architecture below); usage check is
unreliable here as well.

"default" (no file selected) cannot be deleted for any type. For "duplicate template" on
"default", not every type has a fixed source file: without a matching `inc_default/*.tmpl` file
(`linkemail`, `felogin`, `recipe`, `faq`, `map`) or a fixed default file in the module (shop), the
action reports `source_missing`. Glossary has a fixed default file
(`template/default/default.tmpl` inside the module directory).

## Architecture

The complete UI (4 links + ACE editor row + load/create/duplicate/delete/usage-check logic)
lives in three parametrized, shared functions in `include/inc_lib/general.inc.php`:

- `render_cnt_template_editor_links($dir, $usage_reliable, $field_id, $default_value, $label, $wrapper_class)`
  – the 4 links. `$usage_reliable = false` marks types without an automatic usage check (a
  warning replaces the `cntusage` check on delete).
- `render_cnt_template_editor_panel($dir, $current_file, $field_id, $split, $default_value, $label, $extra_targets)`
  – the ACE editor row plus its JS. `$split = true` for type 60 (dropdown value encodes
  `<cpt_key>/<file>`). `$extra_targets` lets several template targets share one editor (used by
  the two article templates).
- `cnt_template_editor_save($dir, $post_field, $split, $default_value, $extra_targets)` – writes
  the edited content back to the file; reads the POST value independently, regardless of how the
  given type otherwise stores the template name in `$content`.

Wiring in JavaScript goes through data attributes (`data-tmpl-dir`, `data-tmpl-field-id`,
`data-tmpl-default-value`, `data-tmpl-label`, `data-usage-reliable`) and
`document.querySelectorAll('[data-tmpl-group]')` – each link group binds itself to its editor.

**Type 60 (Custom Content Part):** The 4 links attach directly to the existing "template" field.
For a subdirectory match, the dropdown value encodes `<cpt_key>/<file>`. `cnt_tmpl_split_value()`
splits this server-side (and `splitDirFile()` in JS client-side) into directory and plain file
name before the file name passes through `sanitize_template_name()` (which disallows slashes).
`cnt_tmpl_custom_dir_valid()`/`cnt_tmpl_custom_match_value()` validate the dynamic
`custom/<cpt_key>` directory. "Create template" always creates new files in the shared
`inc_cntpart/custom/` root directory; edit/duplicate/delete follow the directory of the currently
selected file.

**Module content parts (glossary, shop):** Both are type 30, distinguished via the
`acontent_module` column; their chosen template name lives in the serialized `acontent_form`
field, not in `acontent_template` (hence no reliable usage check, like the other types marked as
such). Their templates live not under `template/inc_cntpart/<dir>/` but inside the module's own
folder (`include/inc_module/mod_glossary/template/`, `include/inc_module/mod_shop/template/`).
`cnt_tmpl_module_base($dir)` resolves `module/glossary`/`module/shop` to the respective module
folder – independent of `$phpwcms['modules']`, since the lightweight AJAX bootstrap in
`ajax_template.php` does not load the module registry (`modules.check.inc.php`).
`cnt_tmpl_module_default_src($dir)` provides the "default" source file for duplication (only
present for glossary).

**Article templates (listing/detail):** Share one editor instead of two simultaneous instances.
Which of the two is currently open is shown in a label in the banner next to the file name.
Switching the dropdown of the template that is *not* currently open leaves the editor unchanged.
"default" is not an empty value here but the option value `"default"`. The "editor stays open
after Update" behaviour additionally remembers which of the two templates was open
(`tmpl_edit_field` parameter, populated from the `cnt_template_active_field` field).

## Security model

- Every action in `ajax_template.php` checks `$_SESSION["wcs_user_admin"]`.
- A directory whitelist per action instead of a free path – no arbitrary directory is reachable.
- File names always pass through `sanitize_template_name()` (prevents path traversal).
- An additional path-containment check via `path_is_within()`.
- `cntduplicate` only allows fixed, hard-coded sources for "default"
  (`$cnt_tmpl_default_src` resp. `cnt_tmpl_module_default_src()`) – no user-controlled path.
- Read/write/delete actions go through GET + `csrftoken`.
- `cntusage` only reads, never writes or deletes – pure information for the UI.
- Deletion is checked client- and server-side against active references (for types with a
  reliable check); for the remaining types, a warning with manual confirmation takes over this
  role instead of the automatic check.

## Known limitations

- Deletion is final – there is no trash/undo for deleted template files.
- No versioning/history of template changes; "duplicate" is the only safeguard against data loss.
- For types without a reliable usage check (see table), the system does not automatically
  prevent deleting a template still in use – that responsibility lies with the admin via the
  warning dialog.
- `include/inc_js/phpwcms.min.js` must be rebuilt manually after changes to `phpwcms.js`
  (`npm run build:js`); there is no automatic rebuild step.
- Leaving the ACE editor's fullscreen mode after a manual height adjustment resets the height to
  auto-grow instead of keeping the dragged height.
- Interaction with custom fields (`cnt_fieldgroup_templates`) when a field group is assigned to
  the same template has not been separately verified.
- Translations of the `be_cnt_template_*` language keys outside German and English are
  machine-generated and have not been reviewed by native speakers.
- There is no automatic mechanism for future, user-added modules – every additional module needs
  the same manual wiring as glossary/shop (a module key in `cnt_tmpl_module_base()`, a dir string
  in `ajax_template.php`'s whitelists, two lines in that module's `cnt.form.php`/`cnt.post.php`).
