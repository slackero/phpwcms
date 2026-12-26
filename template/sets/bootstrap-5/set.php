<?php

/**
 * Bootstrap 5 fallback template set.
 *
 * Template set manifest definitions:
 * - label (required): language-agnostic selector label.
 * - labels (optional): locale => localized selector label; omitted here because
 *   Bootstrap 5 is a brand name. Add e.g. 'labels' => ['de' => '...'] only when a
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
    'label' => 'Bootstrap 5',
    // Add only when a locale-specific selector label is needed:
    // 'labels' => ['de' => 'Bootstrap 5', 'ru' => 'Бутстрап 5', 'zh-cn' => 'Bootstrap 5'],
    'description' => 'Bootstrap 5.3 fallback templates',
    'descriptions' => [
        'ar' => 'قوالب احتياطية Bootstrap 5.3',
        'bg' => 'Резервни шаблони Bootstrap 5.3',
        'bn' => 'Bootstrap 5.3 ফলব্যাক টেমপ্লেট',
        'bs' => 'Bootstrap 5.3 rezervni predlošci',
        'ca' => 'Plantilles de reserva de Bootstrap 5.3',
        'cs' => 'Záložní šablony Bootstrap 5.3',
        'da' => 'Bootstrap 5.3 reserve-skabeloner',
        'de' => 'Bootstrap 5.3 Fallback-Vorlagen',
        'de-at' => 'Bootstrap 5.3 Fallback-Vorlagen',
        'de-ch' => 'Bootstrap 5.3 Fallback-Vorlagen',
        'en' => 'Bootstrap 5.3 fallback templates',
        'es' => 'Plantillas de reserva de Bootstrap 5.3',
        'et' => 'Bootstrap 5.3 varumallid',
        'eu' => 'Bootstrap 5.3 ordezko txantiloiak',
        'fi' => 'Bootstrap 5.3 varatyylipohjat',
        'fr' => 'Gabarits de secours Bootstrap 5.3',
        'gl' => 'Modelos de reserva de Bootstrap 5.3',
        'gr' => 'Πρότυπα εφεδρίας Bootstrap 5.3',
        'hi' => 'Bootstrap 5.3 फ़ॉलबैक टेम्पलेट',
        'hr' => 'Bootstrap 5.3 rezervni predlošci',
        'hu' => 'Bootstrap 5.3 tartalék sablonok',
        'id' => 'Templat cadangan Bootstrap 5.3',
        'is' => 'Bootstrap 5.3 varaskabelón',
        'it' => 'Modelli di fallback Bootstrap 5.3',
        'ja' => 'Bootstrap 5.3 代替テンプレート',
        'lt' => 'Bootstrap 5.3 atsarginiai šablonai',
        'lv' => 'Bootstrap 5.3 rezerves šabloni',
        'mk' => 'Bootstrap 5.3 резервни шаблони',
        'ms' => 'Templat sandaran Bootstrap 5.3',
        'nl' => 'Bootstrap 5.3 fallback-templates',
        'no' => 'Bootstrap 5.3 reserve-maler',
        'pa' => 'Bootstrap 5.3 ਫਾਲਬੈਕ ਟੈਂਪਲੇਟ',
        'pl' => 'Szablony zapasowe Bootstrap 5.3',
        'pt' => 'Modelos de reserva Bootstrap 5.3',
        'ro' => 'Șabloane de rezervă Bootstrap 5.3',
        'ru' => 'Резервные шаблоны Bootstrap 5.3',
        'sk' => 'Záložné šablóny Bootstrap 5.3',
        'sl' => 'Nadomestne predloge Bootstrap 5.3',
        'sq' => 'Shabllone rezervë Bootstrap 5.3',
        'sr' => 'Bootstrap 5.3 rezervni šabloni',
        'sv' => 'Bootstrap 5.3 reservmallar',
        'ta' => 'Bootstrap 5.3 மாற்று வார்ப்புருக்கள்',
        'tr' => 'Bootstrap 5.3 yedek şablonlar',
        'ua' => 'Резервні шаблони Bootstrap 5.3',
        'ur' => 'Bootstrap 5.3 فال بیک ٹیمپلیٹس',
        'vi' => 'Mẫu dự phòng Bootstrap 5.3',
        'zh-cn' => 'Bootstrap 5.3 回退模板',
    ],
    'css' => [
        'vendor/bootstrap/bootstrap.min.css',
        'vendor/bootstrap-icons/bootstrap-icons.min.css',
        'css/set.css',
    ],
    'js' => [
        'vendor/bootstrap/bootstrap.bundle.min.js',
    ],
    'default' => true,
];
