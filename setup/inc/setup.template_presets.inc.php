<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

if (!defined('PHPWCMS_SETUP')) {
    die('You Cannot Access This Script Directly, Have a Nice Day.');
}

/**
 * Load a template set preset definition file.
 *
 * @return array<string, mixed>
 */
function setup_template_preset_file(string $file): array
{
    if (!is_file($file)) {
        return [];
    }

    try {
        $data = (static function (string $path): mixed {
            return require $path;
        })($file);
    } catch (Throwable) {
        return [];
    }

    return is_array($data) ? $data : [];
}

/**
 * Return all template sets that ship page layout presets.
 *
 * @return array<string, array<string, mixed>>
 */
function setup_template_preset_sets(string $docroot, string $templates_dir = 'template'): array
{
    $sets = [];
    $templates_dir = trim(str_replace('\\', '/', $templates_dir), '/');
    if ($templates_dir === '' || str_contains($templates_dir, '..')) {
        return $sets;
    }
    $root = rtrim(str_replace('\\', '/', $docroot), '/') . '/' . $templates_dir . '/sets';
    if (!is_dir($root)) {
        return $sets;
    }

    $entries = scandir($root);
    if (!is_array($entries)) {
        return $sets;
    }

    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..' || $entry === 'legacy' || !preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $entry)) {
            continue;
        }
        $dir = $root . '/' . $entry;
        if (!is_dir($dir) || !is_file($dir . '/presets.php') || !is_file($dir . '/set.php')) {
            continue;
        }

        $manifest = setup_template_preset_file($dir . '/set.php');
        $presets = setup_template_preset_file($dir . '/presets.php');
        $layout_defs = $presets['layouts'] ?? null;
        if (!is_array($layout_defs)) {
            continue;
        }

        $errortext_default = is_string($presets['errortext'] ?? null) ? $presets['errortext'] : '';
        $layouts = [];
        foreach ($layout_defs as $key => $layout) {
            if (!is_string($key) || !preg_match('/^[a-z0-9_-]+$/', $key) || !is_array($layout)) {
                continue;
            }
            $name = trim((string)($layout['name'] ?? ''));
            $maintext = (string)($layout['maintext'] ?? '');
            if ($name === '' || trim($maintext) === '') {
                continue;
            }
            $errortext = is_string($layout['errortext'] ?? null) ? $layout['errortext'] : $errortext_default;
            $layouts[$key] = [
                'key' => $key,
                'name' => $name,
                'maintext' => $maintext,
                'errortext' => $errortext,
            ];
        }
        if ($layouts === []) {
            continue;
        }

        $label = (string)($manifest['labels']['en'] ?? $manifest['label'] ?? '');
        if ($label === '') {
            $label = ucfirst($entry);
        }
        $description = (string)($manifest['descriptions']['en'] ?? $manifest['description'] ?? '');

        $sets[$entry] = [
            'slug' => $entry,
            'label' => $label,
            'description' => $description,
            'default' => !empty($manifest['default']),
            'layouts' => $layouts,
        ];
    }

    uksort($sets, static function (string $a, string $b) use ($sets): int {
        $a_default = !empty($sets[$a]['default']);
        $b_default = !empty($sets[$b]['default']);
        if ($a_default !== $b_default) {
            return $a_default ? -1 : 1;
        }
        return strcmp($a, $b);
    });

    return $sets;
}

/**
 * Return the default set slug.
 *
 * @param array<string, mixed> $sets
 */
function setup_template_preset_default_slug(array $sets): string
{
    foreach ($sets as $slug => $set) {
        if (!empty($set['default'])) {
            return (string)$slug;
        }
    }
    if (isset($sets['bootstrap-5'])) {
        return 'bootstrap-5';
    }

    $slug = array_key_first($sets);

    return $slug === null ? '' : (string)$slug;
}

/**
 * Return the selection shown in the setup wizard by default.
 *
 * @param array<string, mixed> $sets
 * @return list<string>
 */
function setup_template_preset_default_selection(array $sets): array
{
    $slug = setup_template_preset_default_slug($sets);
    if ($slug === '' || empty($sets[$slug]['layouts'])) {
        return [];
    }

    $selection = [];
    foreach (array_keys($sets[$slug]['layouts']) as $layout) {
        $selection[] = $slug . ':' . $layout;
    }

    return $selection;
}

/**
 * Return the fallback selection when the user unchecked every preset.
 *
 * @param array<string, mixed> $sets
 * @return list<string>
 */
function setup_template_preset_fallback_selection(array $sets): array
{
    $slug = setup_template_preset_default_slug($sets);
    if ($slug === '' || empty($sets[$slug]['layouts'])) {
        return [];
    }

    $layout = array_key_first($sets[$slug]['layouts']);

    return $layout === null ? [] : [$slug . ':' . $layout];
}

/**
 * Validate the submitted preset selection.
 *
 * @param array<string, mixed> $sets
 * @param array<mixed>|null $posted
 * @return list<string>
 */
function setup_template_preset_selection(array $sets, ?array $posted = null): array
{
    if ($posted === null) {
        return setup_template_preset_default_selection($sets);
    }

    $wanted = [];
    foreach ($posted as $value) {
        if (is_string($value)) {
            $wanted[$value] = true;
        }
    }

    $selected = [];
    foreach ($sets as $slug => $set) {
        foreach (array_keys($set['layouts']) as $layout) {
            $key = $slug . ':' . $layout;
            if (isset($wanted[$key])) {
                $selected[] = $key;
            }
        }
    }

    return $selected !== [] ? $selected : setup_template_preset_fallback_selection($sets);
}

/**
 * Return the database template name for a preset.
 *
 * @param array<string, mixed> $set
 * @param array<string, mixed> $layout
 */
function setup_template_preset_name(array $set, array $layout): string
{
    return $set['label'] . ' – ' . $layout['name'];
}

/**
 * Build the template_var array for one preset.
 *
 * @param array<string, mixed> $set
 * @param array<string, mixed> $layout
 * @return array<string, mixed>
 */
function setup_template_preset_template_var(array $set, array $layout, int $pagelayout_id): array
{
    $name = setup_template_preset_name($set, $layout);

    return [
        'name' => $name,
        'default' => 0,
        'layout' => $pagelayout_id,
        'css' => ['frontend.css'],
        'htmlhead' => '',
        'headertext' => '',
        'maintext' => $layout['maintext'],
        'footertext' => '',
        'lefttext' => '',
        'righttext' => '',
        'errortext' => $layout['errortext'],
        'jsonload' => '',
        'htmlhead_file' => '',
        'headertext_file' => '',
        'maintext_file' => '',
        'footertext_file' => '',
        'lefttext_file' => '',
        'righttext_file' => '',
        'errortext_file' => '',
        'feloginurl' => '',
        'jslib' => 'jquery-3.7',
        'jslibload' => 0,
        'frontendjs' => 0,
        'googleapi' => 0,
        'onepage' => 0,
        'ie8ignore' => 0,
        'overwrite' => '',
        'cookie_consent' => [
            'enable' => 0,
            'message' => '',
            'dismiss' => '',
            'more' => '',
            'link' => '',
            'theme' => 'light-bottom',
        ],
        'cc_v3' => [
            'enable' => 0,
            'reload_on_change' => 0,
            'title' => '',
            'description' => '',
            'accept_all' => '',
            'accept_necessary' => '',
            'accept_selected' => '',
            'reject_all' => '',
            'customize' => '',
            'link' => '',
            'more' => '',
            'theme' => '',
            'sections' => [
                'general' => ['active' => 1, 'title' => '', 'description' => ''],
                'necessary' => ['active' => 1, 'title' => '', 'description' => ''],
                'functionality' => ['active' => 1, 'title' => '', 'description' => ''],
                'analytics' => ['active' => 1, 'title' => '', 'description' => ''],
                'marketing' => ['active' => 1, 'title' => '', 'description' => ''],
                'social' => ['active' => 1, 'title' => '', 'description' => ''],
                'more' => ['active' => 1, 'title' => '', 'description' => ''],
            ],
            'gui' => [
                'consent' => ['layout' => 'box', 'position' => 'bottom right', 'btn_flip' => 0, 'btn_equal' => 0],
                'preferences' => ['layout' => 'bar wide', 'position' => 'right', 'btn_flip' => 0, 'btn_equal' => 0],
            ],
        ],
        'tracking_ga' => [
            'enable' => 0,
            'id' => '',
            'custom_properties' => '',
            'anonymize' => 1,
            'optout' => 1,
            'cookie_flags' => 1,
        ],
        'tracking_gtm' => [
            'enable' => 0,
            'id' => '',
        ],
        'tracking_piwik' => [
            'enable' => 0,
            'id' => '',
            'url' => '',
        ],
        'donottrack' => 0,
        'require_consent' => [
            'enable' => 0,
            'cookie_name' => 'cookieconsent_dismissed',
            'cookie_value' => 'yes',
        ],
        'set' => $set['slug'],
    ];
}

/**
 * Build the duplicate-detection key for a template row.
 */
function setup_template_preset_dedupe_key(string $name, mixed $template_var): string
{
    $set = '';
    if (is_string($template_var)) {
        $template_var = @unserialize($template_var, ['allowed_classes' => false]);
    }
    if (is_array($template_var)) {
        $set = (string)($template_var['set'] ?? '');
    }

    return strtolower(trim($name)) . "\0" . $set;
}

/**
 * Plan the template rows to insert for a selection.
 *
 * @param array<string, mixed> $sets
 * @param array<mixed> $selection
 * @param array<string, array{default: bool}> $existing dedupe key => default state
 * @return list<array{name: string, template_var: array<string, mixed>, default: int}>
 */
function setup_template_preset_plan(array $sets, array $selection, int $pagelayout_id, array $existing = []): array
{
    $to_install = [];
    foreach ($sets as $slug => $set) {
        foreach ($set['layouts'] as $key => $layout) {
            if (in_array($slug . ':' . $key, $selection, true)) {
                $to_install[] = [$set, $layout];
            }
        }
    }
    if ($to_install === []) {
        foreach (setup_template_preset_fallback_selection($sets) as $key) {
            [$slug, $layout_key] = array_pad(explode(':', $key, 2), 2, '');
            if (isset($sets[$slug]['layouts'][$layout_key])) {
                $to_install[] = [$sets[$slug], $sets[$slug]['layouts'][$layout_key]];
            }
        }
    }

    $has_default = false;
    foreach ($existing as $row) {
        if (!empty($row['default'])) {
            $has_default = true;
            break;
        }
    }

    $plan = [];
    foreach ($to_install as [$set, $layout]) {
        $name = setup_template_preset_name($set, $layout);
        $template_var = setup_template_preset_template_var($set, $layout, $pagelayout_id);
        $key = setup_template_preset_dedupe_key($name, $template_var);
        if (isset($existing[$key])) {
            continue;
        }
        $is_default = $has_default ? 0 : 1;
        $template_var['default'] = $is_default;
        $plan[] = [
            'name' => $name,
            'template_var' => $template_var,
            'default' => $is_default,
        ];
        $existing[$key] = ['default' => (bool)$is_default];
        if ($is_default) {
            $has_default = true;
        }
    }

    return $plan;
}

/**
 * Insert the selected preset layout templates into the database.
 *
 * @param array<mixed> $selection
 * @return array{ok: bool, installed: int, message: string}
 */
function setup_template_preset_install(mysqli $db, string $table_prefix, string $docroot, array $selection, string $templates_dir = 'template'): array
{
    $sets = setup_template_preset_sets($docroot, $templates_dir);
    $prefix = function_exists('setup_normalize_table_prefix')
        ? setup_normalize_table_prefix($table_prefix)
        : (rtrim((string)preg_replace('/[^a-zA-Z0-9_]/', '', trim($table_prefix)), '_') ?: 'phpwcms');

    if ($sets === []) {
        return ['ok' => false, 'installed' => 0, 'message' => 'No template set presets are available.'];
    }

    $pagelayout_table = '`' . $prefix . '_pagelayout`';
    $template_table = '`' . $prefix . '_template`';
    $installed = 0;

    try {
        $result = mysqli_query($db, 'SELECT pagelayout_id FROM ' . $pagelayout_table . ' WHERE pagelayout_trash=0 ORDER BY pagelayout_default DESC, pagelayout_id ASC LIMIT 1');
        $row = $result ? mysqli_fetch_row($result) : null;
        if (!$row) {
            return ['ok' => false, 'installed' => 0, 'message' => 'Template layouts were not installed: the default page layout row is missing.'];
        }
        $pagelayout_id = (int)$row[0];

        $existing = [];
        $result = mysqli_query($db, 'SELECT template_name, template_default, template_var FROM ' . $template_table . ' WHERE template_trash=0');
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $key = setup_template_preset_dedupe_key((string)$row['template_name'], $row['template_var'] ?? '');
                $existing[$key] = ['default' => !empty($row['template_default'])];
            }
        }

        $plan = setup_template_preset_plan($sets, $selection, $pagelayout_id, $existing);
        if ($plan === []) {
            return ['ok' => true, 'installed' => 0, 'message' => 'Template layouts were already present.'];
        }

        $insert = mysqli_prepare($db, 'INSERT INTO ' . $template_table . ' (template_type, template_name, template_default, template_var, template_trash) VALUES (1, ?, ?, ?, 0)');
        if (!$insert) {
            return ['ok' => false, 'installed' => 0, 'message' => 'Template layouts were not installed: ' . mysqli_error($db)];
        }

        $errors = [];
        try {
            foreach ($plan as $preset) {
                $name = $preset['name'];
                $template_var = serialize($preset['template_var']);
                $is_default = $preset['default'];
                mysqli_stmt_bind_param($insert, 'sis', $name, $is_default, $template_var);
                if (mysqli_stmt_execute($insert)) {
                    $installed++;
                } else {
                    $errors[] = $name . ': ' . mysqli_stmt_error($insert);
                }
            }
        } finally {
            mysqli_stmt_close($insert);
        }

        if ($errors !== []) {
            return ['ok' => false, 'installed' => $installed, 'message' => 'Template layouts partially installed (' . $installed . '): ' . implode('; ', $errors)];
        }

        return ['ok' => true, 'installed' => $installed, 'message' => 'Installed ' . $installed . ' template layout(s) from the selected template sets.'];
    } catch (Throwable $e) {
        $message = $installed > 0
            ? 'Template layouts partially installed (' . $installed . '): ' . $e->getMessage()
            : 'Template layouts were not installed: ' . $e->getMessage();
        return ['ok' => false, 'installed' => $installed, 'message' => $message];
    }
}
