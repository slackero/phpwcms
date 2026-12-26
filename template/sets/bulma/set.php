<?php

/**
 * Bulma fallback template set.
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
    'label' => 'Bulma',
    // Add only when a locale-specific selector label is needed:
    // 'labels' => ['de' => 'Bulma', 'ru' => 'Булма', 'zh-cn' => 'Bulma'],
    'description' => 'Bulma 1.0 fallback templates',
    'descriptions' => [
        'ar' => 'قوالب احتياطية Bulma 1.0',
        'bg' => 'Резервни шаблони Bulma 1.0',
        'bn' => 'Bulma 1.0 ফলব্যাক টেমপ্লেট',
        'bs' => 'Bulma 1.0 rezervni predlošci',
        'ca' => 'Plantilles de reserva de Bulma 1.0',
        'cs' => 'Záložní šablony Bulma 1.0',
        'da' => 'Bulma 1.0 reserve-skabeloner',
        'de' => 'Bulma 1.0 Fallback-Vorlagen',
        'de-at' => 'Bulma 1.0 Fallback-Vorlagen',
        'de-ch' => 'Bulma 1.0 Fallback-Vorlagen',
        'en' => 'Bulma 1.0 fallback templates',
        'es' => 'Plantillas de reserva de Bulma 1.0',
        'et' => 'Bulma 1.0 varumallid',
        'eu' => 'Bulma 1.0 ordezko txantiloiak',
        'fi' => 'Bulma 1.0 varatyylipohjat',
        'fr' => 'Gabarits de secours Bulma 1.0',
        'gl' => 'Modelos de reserva de Bulma 1.0',
        'gr' => 'Πρότυπα εφεδρίας Bulma 1.0',
        'hi' => 'Bulma 1.0 फ़ॉलबैक टेम्पलेट',
        'hr' => 'Bulma 1.0 rezervni predlošci',
        'hu' => 'Bulma 1.0 tartalék sablonok',
        'id' => 'Templat cadangan Bulma 1.0',
        'is' => 'Bulma 1.0 varaskabelón',
        'it' => 'Modelli di fallback Bulma 1.0',
        'ja' => 'Bulma 1.0 代替テンプレート',
        'lt' => 'Bulma 1.0 atsarginiai šablonai',
        'lv' => 'Bulma 1.0 rezerves šabloni',
        'mk' => 'Bulma 1.0 резервни шаблони',
        'ms' => 'Templat sandaran Bulma 1.0',
        'nl' => 'Bulma 1.0 fallback-templates',
        'no' => 'Bulma 1.0 reserve-maler',
        'pa' => 'Bulma 1.0 ਫਾਲਬੈਕ ਟੈਂਪਲੇਟ',
        'pl' => 'Szablony zapasowe Bulma 1.0',
        'pt' => 'Modelos de reserva Bulma 1.0',
        'ro' => 'Șabloane de rezervă Bulma 1.0',
        'ru' => 'Резервные шаблоны Bulma 1.0',
        'sk' => 'Záložné šablóny Bulma 1.0',
        'sl' => 'Nadomestne predloge Bulma 1.0',
        'sq' => 'Shabllone rezervë Bulma 1.0',
        'sr' => 'Bulma 1.0 rezervni šabloni',
        'sv' => 'Bulma 1.0 reservmallar',
        'ta' => 'Bulma 1.0 மாற்று வார்ப்புருக்கள்',
        'tr' => 'Bulma 1.0 yedek şablonlar',
        'ua' => 'Резервні шаблони Bulma 1.0',
        'ur' => 'Bulma 1.0 فال بیک ٹیمپلیٹس',
        'vi' => 'Mẫu dự phòng Bulma 1.0',
        'zh-cn' => 'Bulma 1.0 回退模板',
    ],
    'css' => [
        'vendor/bulma/bulma.min.css',
        'css/set.css',
    ],
];
