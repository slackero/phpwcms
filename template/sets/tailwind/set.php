<?php

/**
 * Tailwind CSS fallback template set.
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
    'label' => 'Tailwind CSS',
    // Add only when a locale-specific selector label is needed:
    // 'labels' => ['de' => 'Tailwind CSS', 'ru' => 'Тейлвинд CSS', 'zh-cn' => 'Tailwind CSS'],
    'description' => 'Tailwind CSS 4 fallback templates',
    'descriptions' => [
        'ar' => 'قوالب احتياطية Tailwind CSS 4',
        'bg' => 'Резервни шаблони Tailwind CSS 4',
        'bn' => 'Tailwind CSS 4 ফলব্যাক টেমপ্লেট',
        'bs' => 'Tailwind CSS 4 rezervni predlošci',
        'ca' => 'Plantilles de reserva de Tailwind CSS 4',
        'cs' => 'Záložní šablony Tailwind CSS 4',
        'da' => 'Tailwind CSS 4 reserve-skabeloner',
        'de' => 'Tailwind CSS 4 Fallback-Vorlagen',
        'de-at' => 'Tailwind CSS 4 Fallback-Vorlagen',
        'de-ch' => 'Tailwind CSS 4 Fallback-Vorlagen',
        'es' => 'Plantillas de reserva de Tailwind CSS 4',
        'et' => 'Tailwind CSS 4 varumallid',
        'eu' => 'Tailwind CSS 4 ordezko txantiloiak',
        'fi' => 'Tailwind CSS 4 varatyylipohjat',
        'fr' => 'Gabarits de secours Tailwind CSS 4',
        'gl' => 'Modelos de reserva de Tailwind CSS 4',
        'gr' => 'Πρότυπα εφεδρίας Tailwind CSS 4',
        'hi' => 'Tailwind CSS 4 फ़ॉलबैक टेम्पलेट',
        'hr' => 'Tailwind CSS 4 rezervni predlošci',
        'hu' => 'Tailwind CSS 4 tartalék sablonok',
        'id' => 'Templat cadangan Tailwind CSS 4',
        'is' => 'Tailwind CSS 4 varaskabelón',
        'it' => 'Modelli di fallback Tailwind CSS 4',
        'ja' => 'Tailwind CSS 4 代替テンプレート',
        'lt' => 'Tailwind CSS 4 atsarginiai šablonai',
        'lv' => 'Tailwind CSS 4 rezerves šabloni',
        'mk' => 'Tailwind CSS 4 резервни шаблони',
        'ms' => 'Templat sandaran Tailwind CSS 4',
        'nl' => 'Tailwind CSS 4 fallback-templates',
        'no' => 'Tailwind CSS 4 reserve-maler',
        'pa' => 'Tailwind CSS 4 ਫਾਲਬੈਕ ਟੈਂਪਲੇਟ',
        'pl' => 'Szablony zapasowe Tailwind CSS 4',
        'pt' => 'Modelos de reserva Tailwind CSS 4',
        'ro' => 'Șabloane de rezervă Tailwind CSS 4',
        'ru' => 'Резервные шаблоны Tailwind CSS 4',
        'sk' => 'Záložné šablóny Tailwind CSS 4',
        'sl' => 'Nadomestne predloge Tailwind CSS 4',
        'sq' => 'Shabllone rezervë Tailwind CSS 4',
        'sr' => 'Tailwind CSS 4 rezervni šabloni',
        'sv' => 'Tailwind CSS 4 reservmallar',
        'ta' => 'Tailwind CSS 4 மாற்று வார்ப்புருக்கள்',
        'tr' => 'Tailwind CSS 4 yedek şablonlar',
        'ua' => 'Резервні шаблони Tailwind CSS 4',
        'ur' => 'Tailwind CSS 4 فال بیک ٹیمپلیٹس',
        'vi' => 'Mẫu dự phòng Tailwind CSS 4',
        'zh-cn' => 'Tailwind CSS 4 回退模板',
    ],
    'css' => [
        'vendor/tailwind/tailwind.css',
        'css/set.css',
    ],
];
