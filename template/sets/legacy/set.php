<?php

/**
 * Legacy fallback template set.
 *
 * Template set manifest definitions:
 * - label (required): language-agnostic selector label.
 * - labels (optional): locale => localized selector label, e.g.
 *   'labels' => ['de' => '...']; add a locale only when a localized selector
 *   label is needed, otherwise 'label' is the fallback.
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
    'label' => 'Legacy',
    'labels' => [
        'ar' => 'قديم',
        'bg' => 'Наследен',
        'bn' => 'লিগ্যাসি',
        'bs' => 'Naslijeđeno',
        'ca' => 'Heredat',
        'cs' => 'Zděděné',
        'da' => 'Ældre',
        'de' => 'Altbestand',
        'de-at' => 'Altbestand',
        'de-ch' => 'Altbestand',
        'en' => 'Legacy',
        'es' => 'Heredado',
        'et' => 'Pärand',
        'eu' => 'Ondare',
        'fi' => 'Perinteinen',
        'fr' => 'Hérité',
        'gl' => 'Heredado',
        'gr' => 'Κληρονομιά',
        'hi' => 'विरासत',
        'hr' => 'Naslijeđeno',
        'hu' => 'Örökölt',
        'id' => 'Warisan',
        'is' => 'Arfleifð',
        'it' => 'Ereditato',
        'ja' => 'レガシー',
        'lt' => 'Paveldas',
        'lv' => 'Mantojums',
        'mk' => 'Наследство',
        'ms' => 'Warisan',
        'nl' => 'Oud',
        'no' => 'Arv',
        'pa' => 'ਵਿਰਾਸਤ',
        'pl' => 'Dziedziczone',
        'pt' => 'Herdado',
        'ro' => 'Moștenit',
        'ru' => 'Устаревшие',
        'sk' => 'Dedičstvo',
        'sl' => 'Zapuščina',
        'sq' => 'Trashëgimi',
        'sr' => 'Nasleđeno',
        'sv' => 'Äldre',
        'ta' => 'பாரம்பரியம்',
        'tr' => 'Eski',
        'ua' => 'Застарілі',
        'ur' => 'وراثتی',
        'vi' => 'Kế thừa',
        'zh-cn' => '旧版',
    ],
    'description' => 'Legacy fallback templates',
    'descriptions' => [
        'ar' => 'قوالب احتياطية قديمة',
        'bg' => 'Наследени резервни шаблони',
        'bn' => 'লিগ্যাসি ফলব্যাক টেমপ্লেট',
        'bs' => 'Naslijeđeni rezervni predlošci',
        'ca' => 'Plantilles de reserva heretades',
        'cs' => 'Zděděné záložní šablony',
        'da' => 'Ældre reserve-skabeloner',
        'de' => 'Altbestand-Fallback-Vorlagen',
        'de-at' => 'Altbestand-Fallback-Vorlagen',
        'de-ch' => 'Altbestand-Fallback-Vorlagen',
        'en' => 'Legacy fallback templates',
        'es' => 'Plantillas de reserva heredadas',
        'et' => 'Pärandi varumallid',
        'eu' => 'Ondarezko ordezko txantiloiak',
        'fi' => 'Perinteiset varatyylipohjat',
        'fr' => 'Gabarits de secours hérités',
        'gl' => 'Modelos de reserva heredados',
        'gr' => 'Κληρονομικά πρότυπα εφεδρίας',
        'hi' => 'विरासत फ़ॉलबैक टेम्पलेट',
        'hr' => 'Naslijeđeni rezervni predlošci',
        'hu' => 'Örökölt tartalék sablonok',
        'id' => 'Templat cadangan warisan',
        'is' => 'Arfleifð varaskabelón',
        'it' => 'Modelli di fallback ereditati',
        'ja' => 'レガシー代替テンプレート',
        'lt' => 'Paveldimi atsarginiai šablonai',
        'lv' => 'Mantojuma rezerves šabloni',
        'mk' => 'Наследни резервни шаблони',
        'ms' => 'Templat sandaran warisan',
        'nl' => 'Oude fallback-templates',
        'no' => 'Arvede reserve-maler',
        'pa' => 'ਵਿਰਾਸਤ ਫਾਲਬੈਕ ਟੈਂਪਲੇਟ',
        'pl' => 'Dziedziczone szablony zapasowe',
        'pt' => 'Modelos de reserva herdados',
        'ro' => 'Șabloane de rezervă moștenite',
        'ru' => 'Устаревшие резервные шаблоны',
        'sk' => 'Dedičné záložné šablóny',
        'sl' => 'Zapuščinske nadomestne predloge',
        'sq' => 'Shabllone rezervë të trashëguara',
        'sr' => 'Nasleđeni rezervni šabloni',
        'sv' => 'Äldre reservmallar',
        'ta' => 'பாரம்பரிய மாற்று வார்ப்புருக்கள்',
        'tr' => 'Eski yedek şablonlar',
        'ua' => 'Застарілі резервні шаблони',
        'ur' => 'وراثتی فال بیک ٹیمپلیٹس',
        'vi' => 'Mẫu dự phòng kế thừa',
        'zh-cn' => '旧版回退模板',
    ],
];
