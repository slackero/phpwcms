<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// ----------------------------------------------------------------
// obligate check for phpwcms constants
if (!defined('PHPWCMS_ROOT')) {
    die('You Cannot Access This Script Directly, Have a Nice Day.');
}
// ----------------------------------------------------------------

/**
 * Check whether a template set slug is valid.
 */
function phpwcms_template_set_slug_valid(string $slug): bool {
    return preg_match('/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $slug) === 1;
}

/**
 * Fallback manifest for the physical legacy set template/sets/legacy/.
 *
 * @return array<string, mixed>
 */
function phpwcms_template_set_legacy_manifest(): array {
    return [
        'label'        => 'Legacy',
        'labels'       => [],
        'description'  => '',
        'descriptions' => [],
        'css'          => [],
        'js'           => [],
        'default'      => false,
        'dir'          => '',
    ];
}

/**
 * Validate one relative asset path for a set.
 */
function phpwcms_template_set_asset_path(string $path, string $extension, string $dir): string {
    $path = trim($path);
    if ($path === '' || str_contains($path, "\0") || str_contains($path, '\\')) {
        return '';
    }
    if (str_starts_with($path, '/') || str_starts_with($path, '//')) {
        return '';
    }
    if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $path) || preg_match('#(^|/)\.\.($|/)#', $path)) {
        return '';
    }
    $first_segment = strtolower(explode('/', $path, 2)[0]);
    if (in_array($first_segment, ['tmpl', 'module', 'custom', 'settings'], true)) {
        return '';
    }
    if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== $extension) {
        return '';
    }
    if (phpwcms_template_file_path($dir, $path) === '') {
        return '';
    }

    return str_replace('\\', '/', $path);
}

/**
 * Normalize a locale => text manifest map.
 *
 * @return array<string, string>
 */
function phpwcms_template_set_localized_map(mixed $value): array {
    $result = [];
    foreach (is_array($value) ? $value : [] as $locale => $localized) {
        if (!is_string($locale) || !preg_match('/^[a-z]{2}(?:-[a-z]{2})?$/i', $locale) || !is_string($localized)) {
            continue;
        }
        $localized = trim($localized);
        if ($localized !== '') {
            $result[strtolower($locale)] = $localized;
        }
    }

    return $result;
}

/**
 * Log one invalid manifest asset once per request.
 */
function phpwcms_template_set_log_asset(string $slug, string $type, string $path): void {
    static $logged = [];

    $key = $slug . "\0" . $type . "\0" . $path;
    if (isset($logged[$key])) {
        return;
    }
    $logged[$key] = true;
    error_log('phpwcms template set ' . $slug . ': invalid ' . $type . ' asset ' . $path);
}

/**
 * Load and normalize one set manifest.
 *
 * @return array<string, mixed>
 */
function phpwcms_template_set_manifest(string $slug): array {
    static $cache = [];

    if (array_key_exists($slug, $cache)) {
        return $cache[$slug];
    }

    if ($slug === 'legacy' && !is_dir(rtrim(PHPWCMS_TEMPLATE, '/\\') . '/sets/legacy')) {
        return $cache[$slug] = phpwcms_template_set_legacy_manifest();
    }
    if (!phpwcms_template_set_slug_valid($slug)) {
        return $cache[$slug] = [];
    }

    $sets_root = rtrim(PHPWCMS_TEMPLATE, '/\\') . '/sets';
    $sets_root_real = realpath($sets_root);
    $dir = realpath($sets_root . '/' . $slug);
    if ($sets_root_real === false || $dir === false || !is_dir($dir) || !path_is_within($dir, $sets_root_real)) {
        return $cache[$slug] = $slug === 'legacy' ? phpwcms_template_set_legacy_manifest() : [];
    }

    $fallback_legacy = static function (string $legacy_dir): array {
        $fallback = phpwcms_template_set_legacy_manifest();
        $fallback['dir'] = str_replace('\\', '/', $legacy_dir);

        return $fallback;
    };

    $manifest_file = phpwcms_template_file_path($dir, 'set.php');
    if ($manifest_file === '') {
        return $cache[$slug] = $slug === 'legacy' ? $fallback_legacy($dir) : [];
    }

    $manifest = (static function (string $file) {
        return include $file;
    })($manifest_file);
    if (!is_array($manifest)) {
        return $cache[$slug] = $slug === 'legacy' ? $fallback_legacy($dir) : [];
    }

    $label = isset($manifest['label']) && is_string($manifest['label']) ? trim($manifest['label']) : '';
    if ($label === '') {
        return $cache[$slug] = $slug === 'legacy' ? $fallback_legacy($dir) : [];
    }

    $labels = phpwcms_template_set_localized_map($manifest['labels'] ?? null);

    $description = isset($manifest['description']) && is_string($manifest['description']) ? trim($manifest['description']) : '';
    $descriptions = phpwcms_template_set_localized_map($manifest['descriptions'] ?? null);
    $css = [];
    foreach (is_array($manifest['css'] ?? null) ? $manifest['css'] : [] as $asset) {
        if (!is_string($asset)) {
            phpwcms_template_set_log_asset($slug, 'css', gettype($asset));
            continue;
        }
        $resolved = phpwcms_template_set_asset_path($asset, 'css', $dir);
        if ($resolved !== '') {
            $css[] = $resolved;
        } else {
            phpwcms_template_set_log_asset($slug, 'css', $asset);
        }
    }
    $js = [];
    foreach (is_array($manifest['js'] ?? null) ? $manifest['js'] : [] as $asset) {
        if (!is_string($asset)) {
            phpwcms_template_set_log_asset($slug, 'js', gettype($asset));
            continue;
        }
        $resolved = phpwcms_template_set_asset_path($asset, 'js', $dir);
        if ($resolved !== '') {
            $js[] = $resolved;
        } else {
            phpwcms_template_set_log_asset($slug, 'js', $asset);
        }
    }

    return $cache[$slug] = [
        'label'        => $label,
        'labels'       => $labels,
        'description'  => $description,
        'descriptions' => $descriptions,
        'css'          => $css,
        'js'           => $js,
        'default'      => !empty($manifest['default']),
        'dir'          => str_replace('\\', '/', $dir),
    ];
}

/**
 * Discover installed template sets. Legacy is always available.
 *
 * @return array<string, array<string, mixed>>
 */
function phpwcms_template_sets(): array {
    static $sets = null;

    if ($sets !== null) {
        return $sets;
    }

    $sets = ['legacy' => phpwcms_template_set_legacy_manifest()];
    $sets_root = rtrim(PHPWCMS_TEMPLATE, '/\\') . '/sets';
    if (!is_dir($sets_root)) {
        return $sets;
    }

    foreach (scandir($sets_root) ?: [] as $entry) {
        if ($entry === '.' || $entry === '..' || !phpwcms_template_set_slug_valid($entry)) {
            continue;
        }
        $manifest = phpwcms_template_set_manifest($entry);
        if ($manifest !== []) {
            $sets[$entry] = $manifest;
        }
    }
    ksort($sets);

    return $sets;
}

/**
 * Return installed sets ordered by label, with legacy last.
 *
 * @return array<string, array<string, mixed>>
 */
function phpwcms_template_set_options(): array {
    $sets = phpwcms_template_sets();
    $legacy = $sets['legacy'] ?? null;
    unset($sets['legacy']);
    uasort($sets, static function (array $a, array $b): int {
        return strnatcasecmp($a['label'], $b['label']);
    });
    if ($legacy !== null) {
        $sets['legacy'] = $legacy;
    }

    return $sets;
}

/**
 * Normalize a stored editor value to an installed set slug.
 */
function phpwcms_template_set_editor_value(mixed $stored): string {
    return phpwcms_template_set_configured(is_string($stored) ? $stored : '');
}

/**
 * Return the localized label from a set manifest.
 *
 * Uses the current backend language (or default frontend language), base
 * language fallback, then the language-agnostic manifest label.
 *
 * @param array<string, mixed> $manifest
 */
function phpwcms_template_set_label(array $manifest, string $lang = ''): string {
    return phpwcms_template_set_localized($manifest, 'label', 'labels', $lang);
}

/**
 * Return the localized description from a set manifest.
 *
 * @param array<string, mixed> $manifest
 */
function phpwcms_template_set_description(array $manifest, string $lang = ''): string {
    return phpwcms_template_set_localized($manifest, 'description', 'descriptions', $lang);
}

/**
 * Resolve a localized manifest field with base-language and default fallback.
 *
 * @param array<string, mixed> $manifest
 */
function phpwcms_template_set_localized(array $manifest, string $default_key, string $map_key, string $lang = ''): string {
    if ($lang === '') {
        $lang = (string)($GLOBALS['BE']['LANG'] ?? $GLOBALS['phpwcms']['default_lang'] ?? 'en');
    }
    $lang = strtolower(trim($lang));
    $map = is_array($manifest[$map_key] ?? null) ? $manifest[$map_key] : [];

    if ($lang !== '' && isset($map[$lang]) && $map[$lang] !== '') {
        return $map[$lang];
    }
    if (str_contains($lang, '-')) {
        $base = substr($lang, 0, 2);
        if (isset($map[$base]) && $map[$base] !== '') {
            return $map[$base];
        }
    }

    return isset($manifest[$default_key]) && is_string($manifest[$default_key]) ? $manifest[$default_key] : '';
}

/**
 * Return the default set slug for new templates.
 */
function phpwcms_template_set_default_slug(): string {
    foreach (phpwcms_template_sets() as $slug => $manifest) {
        if (!empty($manifest['default'])) {
            return $slug;
        }
    }

    return 'legacy';
}

/**
 * Validate a stored set slug, falling back to legacy.
 */
function phpwcms_template_set_configured(string $raw): string {
    $slug = trim($raw);
    $sets = phpwcms_template_sets();
    if ($slug !== '' && isset($sets[$slug])) {
        return $slug;
    }

    return 'legacy';
}

/**
 * Return the active set slug for the current layout template.
 */
function phpwcms_template_set_active(): string {
    if (isset($GLOBALS['phpwcms']['template_set']) && is_string($GLOBALS['phpwcms']['template_set']) && trim($GLOBALS['phpwcms']['template_set']) !== '') {
        return phpwcms_template_set_configured($GLOBALS['phpwcms']['template_set']);
    }

    $raw = $GLOBALS['block']['set'] ?? '';

    return phpwcms_template_set_configured(is_string($raw) ? $raw : '');
}

/**
 * Return the filesystem directory of a set, or '' for legacy.
 */
function phpwcms_template_set_dir(string $slug): string {
    $manifest = phpwcms_template_set_manifest($slug);

    return $manifest['dir'] ?? '';
}

/**
 * Resolve a fallback template name through the active set, then legacy.
 */
function phpwcms_template_set_file(string $name): string {
    if (!preg_match('/^[a-z0-9][a-z0-9._-]*\.tmpl$/i', $name)) {
        return '';
    }

    $active = phpwcms_template_set_active();
    if ($active === 'legacy') {
        $path = phpwcms_template_set_lookup('legacy', 'tmpl', $name, true);
        if ($path !== '') {
            return $path;
        }
        return phpwcms_template_set_lookup('legacy', 'tmpl', $name);
    }

    $path = phpwcms_template_set_lookup($active, 'tmpl', $name);
    if ($path !== '') {
        return $path;
    }
    $path = phpwcms_template_set_lookup('legacy', 'tmpl', $name, true);
    if ($path !== '') {
        return $path;
    }

    return phpwcms_template_set_lookup('legacy', 'tmpl', $name);
}

/**
 * Resolve a file inside a set, preferring its custom/ overlay.
 */
function phpwcms_template_set_lookup(string $slug, string $subdir, string $name, bool $custom_only = false): string {
    $set_dir = phpwcms_template_set_dir($slug);
    if ($set_dir === '' || $name === '' || str_contains($name, "\0")) {
        return '';
    }

    $custom = phpwcms_template_file_path($set_dir . '/custom/' . $subdir, $name);
    if ($custom !== '') {
        return $custom;
    }
    if ($custom_only) {
        return '';
    }

    return phpwcms_template_file_path($set_dir . '/' . $subdir, $name);
}

/**
 * Resolve a selectable content part template (site custom wins over set custom).
 */
function phpwcms_template_set_cntpart_file(string $type, string $name): string {
    if (!preg_match('/^[a-z0-9_-]+(?:\/[a-z0-9_-]+)*$/i', $type) || $name === '' || str_contains($name, "\0")) {
        return '';
    }

    if (preg_match('/^list\.([a-z0-9](?:[a-z0-9-]*[a-z0-9])?):(.+)$/', $name, $match)) {
        $name = $match[1] . ':list.' . $match[2];
    }

    $slug = '';
    if (preg_match('/^([a-z0-9](?:[a-z0-9-]*[a-z0-9])?):(.+)$/', $name, $match)) {
        $slug = $match[1];
        $name = $match[2];
    }

    if ($slug === '') {
        $site = phpwcms_template_file_path(rtrim(PHPWCMS_TEMPLATE, '/\\') . '/inc_cntpart/' . $type, $name);
        if ($site !== '') {
            return $site;
        }
        $slug = phpwcms_template_set_active();
    }

    return phpwcms_template_set_lookup($slug, 'cntpart/' . $type, $name, true);
}

/**
 * Resolve a template/category overwrite file from the active set.
 */
function phpwcms_template_set_settings_file(string $name): string {
    if ($name === '' || str_contains($name, "\0")) {
        return '';
    }

    $slug = phpwcms_template_set_active();
    if (preg_match('/^([a-z0-9](?:[a-z0-9-]*[a-z0-9])?):(.+)$/', $name, $match)) {
        $slug = $match[1];
        $name = $match[2];
    }
    if (str_contains($name, '/') || str_contains($name, '\\')) {
        return '';
    }

    return phpwcms_template_set_lookup($slug, 'settings/template_default', $name);
}

/**
 * Resolve a module template through the active set, then module fallback dirs.
 *
 * @param string   $module       Module slug, e.g. shop, calendar, glossary
 * @param string   $name         Template name relative to the module template dir
 * @param string[] $fallback_dirs Existing module template directories in priority order
 */
function phpwcms_template_set_module_file(string $module, string $name, array $fallback_dirs = []): string {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]*$/i', $module) || $name === '' || str_contains($name, "\0")) {
        return '';
    }

    if (preg_match('/^([a-z0-9](?:[a-z0-9-]*[a-z0-9])?):(.+)$/', $name, $match)) {
        return phpwcms_template_set_lookup($match[1], 'module/' . $module, $match[2]);
    }

    $path = phpwcms_template_set_lookup(phpwcms_template_set_active(), 'module/' . $module, $name);
    if ($path !== '') {
        return $path;
    }

    foreach ($fallback_dirs as $dir) {
        if (!is_string($dir) || $dir === '') {
            continue;
        }
        $path = phpwcms_template_file_path($dir, $name);
        if ($path !== '') {
            return $path;
        }
    }

    return '';
}

/**
 * Return normalized asset lists for a set.
 *
 * @return array{css: list<string>, js: list<string>}
 */
function phpwcms_template_set_assets(string $slug): array {
    $manifest = phpwcms_template_set_manifest($slug);

    return [
        'css' => $manifest['css'] ?? [],
        'js'  => $manifest['js'] ?? [],
    ];
}

/**
 * Build validated head markup for a set's assets.
 */
function phpwcms_template_set_head(string $slug): string {
    $manifest = phpwcms_template_set_manifest($slug);
    if ($manifest === [] || ($manifest['dir'] ?? '') === '') {
        return '';
    }

    $base = TEMPLATE_PATH . 'sets/' . $slug . '/';
    $tag_close = defined('HTML_TAG_CLOSE') ? HTML_TAG_CLOSE : '>';
    $lines = [];
    foreach ($manifest['css'] as $path) {
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));
        $url = $base . $encoded;
        $lines[] = '  <link rel="stylesheet" type="text/css" href="' . html($url) . '"' . $tag_close;
    }
    foreach ($manifest['js'] as $path) {
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));
        $url = $base . $encoded;
        $lines[] = '  <script src="' . html($url) . '"></script>';
    }

    return implode("\n", $lines);
}

/**
 * Resolve a set's template_default.php override file path.
 */
function phpwcms_template_set_config_file(string $slug): string {
    $files = phpwcms_template_set_config_files($slug);

    return $files[0] ?? '';
}

/**
 * Resolve a set's shipped and custom template_default.php files in load order.
 *
 * @return list<string>
 */
function phpwcms_template_set_config_files(string $slug): array {
    $manifest = phpwcms_template_set_manifest($slug);
    if ($manifest === [] || ($manifest['dir'] ?? '') === '') {
        return [];
    }

    $files = [];
    $shipped = phpwcms_template_file_path($manifest['dir'], 'template_default.php');
    if ($shipped !== '') {
        $files[] = $shipped;
    }
    $custom = phpwcms_template_file_path($manifest['dir'] . '/custom', 'template_default.php');
    if ($custom !== '') {
        $files[] = $custom;
    }

    return $files;
}
