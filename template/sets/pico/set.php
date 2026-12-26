<?php

/**
 * Pico CSS fallback template set.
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
    'label' => 'Pico CSS',
    // Add only when a locale-specific selector label is needed:
    // 'labels' => ['de' => 'Pico CSS', 'ru' => 'Пико CSS', 'zh-cn' => 'Pico CSS'],
    'description' => 'Pico CSS 2 fallback templates',
    'descriptions' => [
        'ar' => 'قوالب احتياطية Pico CSS 2',
        'bg' => 'Резервни шаблони Pico CSS 2',
        'bn' => 'Pico CSS 2 ফলব্যাক টেমপ্লেট',
        'bs' => 'Pico CSS 2 rezervni predlošci',
        'ca' => 'Plantilles de reserva de Pico CSS 2',
        'cs' => 'Záložní šablony Pico CSS 2',
        'da' => 'Pico CSS 2 reserve-skabeloner',
        'de' => 'Pico CSS 2 Fallback-Vorlagen',
        'de-at' => 'Pico CSS 2 Fallback-Vorlagen',
        'de-ch' => 'Pico CSS 2 Fallback-Vorlagen',
        'en' => 'Pico CSS 2 fallback templates',
        'es' => 'Plantillas de reserva de Pico CSS 2',
        'et' => 'Pico CSS 2 varumallid',
        'eu' => 'Pico CSS 2 ordezko txantiloiak',
        'fi' => 'Pico CSS 2 varatyylipohjat',
        'fr' => 'Gabarits de secours Pico CSS 2',
        'gl' => 'Modelos de reserva de Pico CSS 2',
        'gr' => 'Πρότυπα εφεδρίας Pico CSS 2',
        'hi' => 'Pico CSS 2 फ़ॉलबैक टेम्पलेट',
        'hr' => 'Pico CSS 2 rezervni predlošci',
        'hu' => 'Pico CSS 2 tartalék sablonok',
        'id' => 'Templat cadangan Pico CSS 2',
        'is' => 'Pico CSS 2 varaskabelón',
        'it' => 'Modelli di fallback Pico CSS 2',
        'ja' => 'Pico CSS 2 代替テンプレート',
        'lt' => 'Pico CSS 2 atsarginiai šablonai',
        'lv' => 'Pico CSS 2 rezerves šabloni',
        'mk' => 'Pico CSS 2 резервни шаблони',
        'ms' => 'Templat sandaran Pico CSS 2',
        'nl' => 'Pico CSS 2 fallback-templates',
        'no' => 'Pico CSS 2 reserve-maler',
        'pa' => 'Pico CSS 2 ਫਾਲਬੈਕ ਟੈਂਪਲੇਟ',
        'pl' => 'Szablony zapasowe Pico CSS 2',
        'pt' => 'Modelos de reserva Pico CSS 2',
        'ro' => 'Șabloane de rezervă Pico CSS 2',
        'ru' => 'Резервные шаблоны Pico CSS 2',
        'sk' => 'Záložné šablóny Pico CSS 2',
        'sl' => 'Nadomestne predloge Pico CSS 2',
        'sq' => 'Shabllone rezervë Pico CSS 2',
        'sr' => 'Pico CSS 2 rezervni šabloni',
        'sv' => 'Pico CSS 2 reservmallar',
        'ta' => 'Pico CSS 2 மாற்று வார்ப்புருக்கள்',
        'tr' => 'Pico CSS 2 yedek şablonlar',
        'ua' => 'Резервні шаблони Pico CSS 2',
        'ur' => 'Pico CSS 2 فال بیک ٹیمپلیٹس',
        'vi' => 'Mẫu dự phòng Pico CSS 2',
        'zh-cn' => 'Pico CSS 2 回退模板',
    ],
    'css' => [
        'vendor/pico/pico.min.css',
        'css/set.css',
    ],
];
