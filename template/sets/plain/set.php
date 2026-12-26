<?php

/**
 * Plain fallback template set.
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
    'label' => 'Plain',
    'labels' => [
        'en' => 'Plain',
        'ar' => 'بسيط',
        'bg' => 'Обикновен',
        'bn' => 'সরল',
        'bs' => 'Jednostavan',
        'ca' => 'Senzill',
        'cs' => 'Jednoduchý',
        'da' => 'Enkel',
        'de' => 'Schlicht',
        'de-at' => 'Schlicht',
        'de-ch' => 'Schlicht',
        'es' => 'Sencillo',
        'et' => 'Lihtne',
        'eu' => 'Sinplea',
        'fi' => 'Yksinkertainen',
        'fr' => 'Simple',
        'gl' => 'Sinxelo',
        'gr' => 'Απλό',
        'hi' => 'सादा',
        'hr' => 'Jednostavan',
        'hu' => 'Egyszerű',
        'id' => 'Sederhana',
        'is' => 'Einfalt',
        'it' => 'Semplice',
        'ja' => 'プレーン',
        'lt' => 'Paprastas',
        'lv' => 'Vienkāršs',
        'mk' => 'Едноставен',
        'ms' => 'Ringkas',
        'nl' => 'Eenvoudig',
        'no' => 'Enkel',
        'pa' => 'ਸਾਦਾ',
        'pl' => 'Prosty',
        'pt' => 'Simples',
        'ro' => 'Simplu',
        'ru' => 'Простой',
        'sk' => 'Jednoduchý',
        'sl' => 'Preprost',
        'sq' => 'I thjeshtë',
        'sr' => 'Једноставан',
        'sv' => 'Enkel',
        'ta' => 'எளிய',
        'tr' => 'Sade',
        'ua' => 'Простий',
        'ur' => 'سادہ',
        'vi' => 'Đơn giản',
        'zh-cn' => '简洁',
    ],
    'description' => 'Framework-free semantic templates',
    'descriptions' => [
        'ar' => 'قوالب دلالية بدون إطار عمل',
        'bg' => 'Семантични шаблони без рамка',
        'bn' => 'ফ্রেমওয়ার্ক-মুক্ত সেমান্টিক টেমপ্লেট',
        'bs' => 'Semantički predlošci bez okvira',
        'ca' => 'Plantilles semàntiques sense framework',
        'cs' => 'Sémantické šablony bez frameworku',
        'da' => 'Semantiske skabeloner uden framework',
        'de' => 'Frameworkfreie semantische Vorlagen',
        'de-at' => 'Frameworkfreie semantische Vorlagen',
        'de-ch' => 'Frameworkfreie semantische Vorlagen',
        'es' => 'Plantillas semánticas sin framework',
        'et' => 'Raamistikuvabad semantilised mallid',
        'eu' => 'Frameworkik gabeko txantiloi semantikoak',
        'fi' => 'Kehyksettömät semanttiset mallit',
        'fr' => 'Gabarits sémantiques sans framework',
        'gl' => 'Modelos semánticos sen framework',
        'gr' => 'Σημασιολογικά πρότυπα χωρίς framework',
        'hi' => 'फ्रेमवर्क-मुक्त सिमांटिक टेम्पलेट',
        'hr' => 'Semantički predlošci bez okvira',
        'hu' => 'Keretrendszer nélküli szemantikus sablonok',
        'id' => 'Templat semantik tanpa framework',
        'is' => 'Merkingarleg sniðmát án ramma',
        'it' => 'Modelli semantici senza framework',
        'ja' => 'フレームワーク不要のセマンティックテンプレート',
        'lt' => 'Semantiniai šablonai be karkaso',
        'lv' => 'Semantiski šabloni bez ietvara',
        'mk' => 'Семантички шаблони без рамка',
        'ms' => 'Templat semantik tanpa rangka kerja',
        'nl' => 'Semantische templates zonder framework',
        'no' => 'Semantiske maler uten rammeverk',
        'pa' => 'ਫਰੇਮਵਰਕ-ਰਹਿਤ ਸੈਮਾਂਟਿਕ ਟੈਂਪਲੇਟ',
        'pl' => 'Semantyczne szablony bez frameworka',
        'pt' => 'Modelos semânticos sem framework',
        'ro' => 'Șabloane semantice fără framework',
        'ru' => 'Семантические шаблоны без фреймворка',
        'sk' => 'Sémantické šablóny bez frameworku',
        'sl' => 'Semantične predloge brez ogrodja',
        'sq' => 'Shabllone semantike pa kornizë',
        'sr' => 'Семантички шаблони без оквира',
        'sv' => 'Semantiska mallar utan ramverk',
        'ta' => 'பிரேம்வொர்க் இல்லாத சொற்பொருள் வார்ப்புருக்கள்',
        'tr' => 'Çerçevesiz anlamsal şablonlar',
        'ua' => 'Семантичні шаблони без фреймворку',
        'ur' => 'فریم ورک کے بغیر معنوی ٹیمپلیٹس',
        'vi' => 'Mẫu ngữ nghĩa không dùng framework',
        'zh-cn' => '无框架语义模板',
    ],
    'css' => [
        'css/set.css',
    ],
];
