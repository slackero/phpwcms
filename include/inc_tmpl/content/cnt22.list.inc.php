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
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}
// ----------------------------------------------------------------

// RSS Feed

$cinfo = [];
if (!empty($row['acontent_title'])) {
    $cinfo[] = html(getCleanSubString($row['acontent_title'], 55, '&#8230;'));
}
if (!empty($row['acontent_subtitle'])) {
    $cinfo[] = html(getCleanSubString($row['acontent_subtitle'], 55, '&#8230;'));
}

$cinfo_result = implode(' / ', $cinfo);
$rssfeed = @unserialize($row['acontent_form'], ['allowed_classes' => false]);

echo '<div class="col-12">';
if (!empty($rssfeed['rssurl'])) {
    echo '<a class="me-2" href="' . html($rssfeed['rssurl']) . '" target="_blank" rel="noopener noreferrer" title="' . html($rssfeed['rssurl']) . '">';
    echo '<i class="fa-solid fa-rss"></i></a>';
}
if ($cinfo_result !== '') {
    echo '<a href="phpwcms.php?do=articles&amp;p=2&amp;s=1&amp;aktion=2&amp;id=' . $article['article_id'] . '&amp;acid=' . $row['acontent_id'] . '">' . $cinfo_result . '</a>';
}
echo '</div>';