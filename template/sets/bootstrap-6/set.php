<?php

/**
 * Bootstrap 6 fallback template set.
 *
 * Template set manifest definitions:
 * - label (required): language-agnostic selector label.
 * - labels (optional): locale => localized selector label; omitted here because
 *   the label is a brand name. Add e.g. 'labels' => ['de' => '...'] only when a
 *   locale-specific selector label is needed.
 * - description (optional): language-agnostic manifest description.
 * - descriptions (optional): locale => localized manifest description.
 * - css / js (optional): set-relative .css/.js asset paths in manifest order.
 * - default (optional): bool, preselect for new layout templates.
 * - tmpl/ (set fallback): <type>.tmpl fallback templates, including print/pdf/newsletter.
 * - module/<module>/ (optional): module template overrides.
 * - custom/ (optional): set overlay with template_default.php, tmpl/, cntpart/, settings/, module/.
 * - template_default.php (optional): $template_default overrides.
 * - css/, js/, img/, vendor/ (optional): self-contained assets with licenses.
 */

return [
    'label' => 'Bootstrap 6',
    // Add only when a locale-specific selector label is needed:
    // 'labels' => ['de' => 'Bootstrap 6', 'ru' => 'Бутстрап 6', 'zh-cn' => 'Bootstrap 6'],
    'description' => 'Bootstrap 6.0 alpha fallback templates',
    'descriptions' => [
        'ar' => 'قوالب احتياطية Bootstrap 6.0 alpha',
        'bg' => 'Резервни шаблони Bootstrap 6.0 alpha',
        'bn' => 'Bootstrap 6.0 alpha ফলব্যাক টেমপ্লেট',
        'bs' => 'Bootstrap 6.0 alpha rezervni predlošci',
        'ca' => 'Plantilles de reserva de Bootstrap 6.0 alpha',
        'cs' => 'Záložní šablony Bootstrap 6.0 alpha',
        'da' => 'Bootstrap 6.0 alpha reserve-skabeloner',
        'de' => 'Bootstrap 6.0 alpha Fallback-Vorlagen',
        'de-at' => 'Bootstrap 6.0 alpha Fallback-Vorlagen',
        'de-ch' => 'Bootstrap 6.0 alpha Fallback-Vorlagen',
        'es' => 'Plantillas de reserva de Bootstrap 6.0 alpha',
        'et' => 'Bootstrap 6.0 alpha varumallid',
        'eu' => 'Bootstrap 6.0 alpha ordezko txantiloiak',
        'fi' => 'Bootstrap 6.0 alpha varatyylipohjat',
        'fr' => 'Gabarits de secours Bootstrap 6.0 alpha',
        'gl' => 'Modelos de reserva de Bootstrap 6.0 alpha',
        'gr' => 'Πρότυπα εφεδρίας Bootstrap 6.0 alpha',
        'hi' => 'Bootstrap 6.0 alpha फ़ॉलबैक टेम्पलेट',
        'hr' => 'Bootstrap 6.0 alpha rezervni predlošci',
        'hu' => 'Bootstrap 6.0 alpha tartalék sablonok',
        'id' => 'Templat cadangan Bootstrap 6.0 alpha',
        'is' => 'Bootstrap 6.0 alpha varaskabelón',
        'it' => 'Modelli di fallback Bootstrap 6.0 alpha',
        'ja' => 'Bootstrap 6.0 alpha 代替テンプレート',
        'lt' => 'Bootstrap 6.0 alpha atsarginiai šablonai',
        'lv' => 'Bootstrap 6.0 alpha rezerves šabloni',
        'mk' => 'Bootstrap 6.0 alpha резервни шаблони',
        'ms' => 'Templat sandaran Bootstrap 6.0 alpha',
        'nl' => 'Bootstrap 6.0 alpha fallback-templates',
        'no' => 'Bootstrap 6.0 alpha reserve-maler',
        'pa' => 'Bootstrap 6.0 alpha ਫਾਲਬੈਕ ਟੈਂਪਲੇਟ',
        'pl' => 'Szablony zapasowe Bootstrap 6.0 alpha',
        'pt' => 'Modelos de reserva Bootstrap 6.0 alpha',
        'ro' => 'Șabloane de rezervă Bootstrap 6.0 alpha',
        'ru' => 'Резервные шаблоны Bootstrap 6.0 alpha',
        'sk' => 'Záložné šablóny Bootstrap 6.0 alpha',
        'sl' => 'Nadomestne predloge Bootstrap 6.0 alpha',
        'sq' => 'Shabllone rezervë Bootstrap 6.0 alpha',
        'sr' => 'Bootstrap 6.0 alpha rezervni šabloni',
        'sv' => 'Bootstrap 6.0 alpha reservmallar',
        'ta' => 'Bootstrap 6.0 alpha மாற்று வார்ப்புருக்கள்',
        'tr' => 'Bootstrap 6.0 alpha yedek şablonlar',
        'ua' => 'Резервні шаблони Bootstrap 6.0 alpha',
        'ur' => 'Bootstrap 6.0 alpha فال بیک ٹیمپلیٹس',
        'vi' => 'Mẫu dự phòng Bootstrap 6.0 alpha',
        'zh-cn' => 'Bootstrap 6.0 alpha 回退模板',
    ],
    'css' => [
        'vendor/bootstrap/bootstrap.min.css',
        'vendor/bootstrap-icons/bootstrap-icons.min.css',
        'css/set.css',
    ],
    'js' => [
        'vendor/bootstrap/bootstrap.bundle.min.js',
    ],
];
