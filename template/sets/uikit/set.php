<?php

/**
 * UIkit fallback template set.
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
    'label' => 'UIkit',
    // Add only when a locale-specific selector label is needed:
    // 'labels' => ['de' => 'UIkit', 'ru' => 'Юайкит', 'zh-cn' => 'UIkit'],
    'description' => 'UIkit 3 fallback templates',
    'descriptions' => [
        'ar' => 'قوالب احتياطية UIkit 3',
        'bg' => 'Резервни шаблони UIkit 3',
        'bn' => 'UIkit 3 ফলব্যাক টেমপ্লেট',
        'bs' => 'UIkit 3 rezervni predlošci',
        'ca' => 'Plantilles de reserva de UIkit 3',
        'cs' => 'Záložní šablony UIkit 3',
        'da' => 'UIkit 3 reserve-skabeloner',
        'de' => 'UIkit 3 Fallback-Vorlagen',
        'de-at' => 'UIkit 3 Fallback-Vorlagen',
        'de-ch' => 'UIkit 3 Fallback-Vorlagen',
        'en' => 'UIkit 3 fallback templates',
        'es' => 'Plantillas de reserva de UIkit 3',
        'et' => 'UIkit 3 varumallid',
        'eu' => 'UIkit 3 ordezko txantiloiak',
        'fi' => 'UIkit 3 varatyylipohjat',
        'fr' => 'Gabarits de secours UIkit 3',
        'gl' => 'Modelos de reserva de UIkit 3',
        'gr' => 'Πρότυπα εφεδρίας UIkit 3',
        'hi' => 'UIkit 3 फ़ॉलबैक टेम्पलेट',
        'hr' => 'UIkit 3 rezervni predlošci',
        'hu' => 'UIkit 3 tartalék sablonok',
        'id' => 'Templat cadangan UIkit 3',
        'is' => 'UIkit 3 varaskabelón',
        'it' => 'Modelli di fallback UIkit 3',
        'ja' => 'UIkit 3 代替テンプレート',
        'lt' => 'UIkit 3 atsarginiai šablonai',
        'lv' => 'UIkit 3 rezerves šabloni',
        'mk' => 'UIkit 3 резервни шаблони',
        'ms' => 'Templat sandaran UIkit 3',
        'nl' => 'UIkit 3 fallback-templates',
        'no' => 'UIkit 3 reserve-maler',
        'pa' => 'UIkit 3 ਫਾਲਬੈਕ ਟੈਂਪਲੇਟ',
        'pl' => 'Szablony zapasowe UIkit 3',
        'pt' => 'Modelos de reserva UIkit 3',
        'ro' => 'Șabloane de rezervă UIkit 3',
        'ru' => 'Резервные шаблоны UIkit 3',
        'sk' => 'Záložné šablóny UIkit 3',
        'sl' => 'Nadomestne predloge UIkit 3',
        'sq' => 'Shabllone rezervë UIkit 3',
        'sr' => 'UIkit 3 rezervni šabloni',
        'sv' => 'UIkit 3 reservmallar',
        'ta' => 'UIkit 3 மாற்று வார்ப்புருக்கள்',
        'tr' => 'UIkit 3 yedek şablonlar',
        'ua' => 'Резервні шаблони UIkit 3',
        'ur' => 'UIkit 3 فال بیک ٹیمپلیٹس',
        'vi' => 'Mẫu dự phòng UIkit 3',
        'zh-cn' => 'UIkit 3 回退模板',
    ],
    'css' => [
        'vendor/uikit/uikit.min.css',
        'css/set.css',
    ],
    'js' => [
        'vendor/uikit/uikit.min.js',
        'vendor/uikit/uikit-icons.min.js',
    ],
];
