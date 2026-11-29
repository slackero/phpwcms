<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// general wrapper for ajax based queries
$phpwcms = array('SESSION_START' => true);
require_once '../config/conf.inc.php';
require_once '../inc_lib/default.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/helper.session.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/dbcon.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/general.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lib/backend.functions.inc.php';
require_once PHPWCMS_ROOT.'/include/inc_lang/backend/en/lang.inc.php';
if(!empty($_SESSION["wcs_user_lang_custom"]) && preg_match('/^[a-z]{2}$/i', $_SESSION["wcs_user_lang"]) && is_file(PHPWCMS_ROOT.'/include/inc_lang/backend/'.substr($_SESSION["wcs_user_lang"],0,2).'/lang.inc.php')) { //use custom lang if available -> was set in login.php
    include(PHPWCMS_ROOT.'/include/inc_lang/backend/'.substr($_SESSION["wcs_user_lang"],0,2).'/lang.inc.php');
}

if(empty($_SESSION["wcs_user_id"]) || !validate_csrf_get_token()) {
    die('Sorry, access forbidden');
}

//get variables
$action = isset($_REQUEST['action']) ? $_REQUEST['action'] : '';
$ctntemplate = isset($_REQUEST['template']) ? $_REQUEST['template'] : '';
$ctnid = isset($_REQUEST['id']) ? $_REQUEST['id'] : '';
//echo readfile ($ctntemplate);

if ($action == 'form') {
    // constrain the readable file to the frontend template directory —
    // no traversal, no absolute paths
    $safe_template = str_replace('\\', '/', $ctntemplate);
    if ($safe_template === '' || strpos($safe_template, '..') !== false || $safe_template[0] === '/' || preg_match('/^[a-zA-Z]:/', $safe_template) || strpos($safe_template, 'template/') !== 0) {
        die('Sorry, access forbidden');
    }
    $frontend_css = read_textfile($safe_template);
    $frontend_css = ($frontend_css) ? html($frontend_css) : "";
    echo $frontend_css;
} elseif ($action == 'cntform') {

    // Inline editing of content-part templates (e.g. WYSIWYG HTML) directly
    // from the article content editor, using the backend ACE editor.
    // Restricted to backend admins since this exposes raw template source.
    if (empty($_SESSION["wcs_user_admin"])) {
        die('Sorry, access forbidden');
    }

    // whitelist of content-part template sub-directories this feature supports
    $cnt_tmpl_dirs = array(
        'wysiwyg', 'plaintext', 'imagetext', 'imagetable', 'linkemail', 'bulletlist',
        'linklist', 'html', 'filelist', 'multimedia', 'code', 'search', 'flashplayer',
        'felogin', 'images', 'imagespecial', 'tabs', 'news',
        // usage check before deleting is NOT reliable for these 7 (see cntusage/
        // cntdelete below and render_cnt_template_editor_links()) - edit/create/
        // duplicate work normally, but the UI warns instead of checking before delete
        'teaser', 'guestbook', 'rssfeed', 'recipe', 'faq', 'reference', 'map',
        // 'custom' (type 60, Custom Content Part) is a third, separate case: its
        // own template directory IS reliably recorded in acontent_template (see
        // cntusage/cntdelete below), so it gets a full, reliable usage check -
        // what makes it special is that its template directory isn't fixed, it
        // can be inc_cntpart/custom/ itself or a dedicated inc_cntpart/custom/
        // <cpt_key>/ subfolder per defined Custom Content Part. The dynamic
        // 'custom/<cpt_key>' half of that is validated separately via
        // cnt_tmpl_custom_dir_valid() below, not listed here (there's no fixed
        // set of cpt_key values to enumerate up front).
        'custom',
        // Article-level templates (not a content-part type at all - the article
        // summary's "listing"/"detail" template dropdowns). Same unreliable-usage-
        // check situation as the 7 types above, for a different reason: their
        // selected filename lives in the serialized article.article_image column,
        // not in articlecontent.acontent_template at all - see cntdelete below.
        'articlesummary/list', 'articlesummary/article',
        // Module content parts (type 30) with their own template/ folder, vetted
        // one by one in cnt_tmpl_module_base() - same unreliable-usage-check
        // situation as the 7 types above, for yet another reason: their selected
        // filename lives in the serialized acontent_form blob, not in
        // acontent_template - see cntdelete below.
        'module/glossary', 'module/shop',
    );

    $cnt_tmpl_dir  = isset($_REQUEST['dir']) ? (string) $_REQUEST['dir'] : '';
    $cnt_tmpl_file = isset($_REQUEST['file']) ? sanitize_template_name($_REQUEST['file']) : '';

    if ((!in_array($cnt_tmpl_dir, $cnt_tmpl_dirs, true) && !cnt_tmpl_custom_dir_valid($cnt_tmpl_dir)) || $cnt_tmpl_file === '') {
        die('Sorry, access forbidden');
    }

    $cnt_tmpl_base = cnt_tmpl_module_base($cnt_tmpl_dir) ?? (PHPWCMS_TEMPLATE . 'inc_cntpart/' . $cnt_tmpl_dir);
    $cnt_tmpl_full = $cnt_tmpl_base . '/' . $cnt_tmpl_file;

    if (!path_is_within($cnt_tmpl_full, $cnt_tmpl_base) || !is_file($cnt_tmpl_full)) {
        die('Sorry, access forbidden');
    }

    header('Content-Type: text/plain; charset=utf-8');
    echo read_textfile($cnt_tmpl_full);

} elseif ($action == 'cntduplicate') {

    // Duplicate a content-part template file under a new name, in the same
    // directory, so editors can keep the original intact and work on a copy.
    // Restricted to backend admins - see action "cntform" for the read side.
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION["wcs_user_admin"])) {
        echo json_encode(array('error' => 'forbidden'));
        exit;
    }

    $cnt_tmpl_dirs = array(
        'wysiwyg', 'plaintext', 'imagetext', 'imagetable', 'linkemail', 'bulletlist',
        'linklist', 'html', 'filelist', 'multimedia', 'code', 'search', 'flashplayer',
        'felogin', 'images', 'imagespecial', 'tabs', 'news',
        // usage check before deleting is NOT reliable for these 7 (see cntusage/
        // cntdelete below and render_cnt_template_editor_links()) - edit/create/
        // duplicate work normally, but the UI warns instead of checking before delete
        'teaser', 'guestbook', 'rssfeed', 'recipe', 'faq', 'reference', 'map',
        // 'custom' (type 60, Custom Content Part) is a third, separate case: its
        // own template directory IS reliably recorded in acontent_template (see
        // cntusage/cntdelete below), so it gets a full, reliable usage check -
        // what makes it special is that its template directory isn't fixed, it
        // can be inc_cntpart/custom/ itself or a dedicated inc_cntpart/custom/
        // <cpt_key>/ subfolder per defined Custom Content Part. The dynamic
        // 'custom/<cpt_key>' half of that is validated separately via
        // cnt_tmpl_custom_dir_valid() below, not listed here (there's no fixed
        // set of cpt_key values to enumerate up front).
        'custom',
        // Article-level templates (article summary "listing"/"detail") - see the
        // matching comment in action "cntform" above.
        'articlesummary/list', 'articlesummary/article',
        // Module content parts - see the matching comment in action "cntform" above.
        'module/glossary', 'module/shop',
    );

    // the implicit "Standard" option has no file in inc_cntpart/ - it falls back to this
    // built-in default file (see include/inc_front/content/cnt14.article.inc.php); duplicating
    // "Standard" (empty file param) copies from here instead.
    $cnt_tmpl_default_src = array(
        'wysiwyg'      => PHPWCMS_TEMPLATE . 'inc_default/wysiwyg.tmpl',
        'plaintext'    => PHPWCMS_TEMPLATE . 'inc_default/plaintext.tmpl',
        'imagetext'    => PHPWCMS_TEMPLATE . 'inc_default/imagetext.tmpl',
        'imagetable'   => PHPWCMS_TEMPLATE . 'inc_default/imagetable.tmpl',
        'bulletlist'   => PHPWCMS_TEMPLATE . 'inc_default/bulletlist.tmpl',
        'linklist'     => PHPWCMS_TEMPLATE . 'inc_default/linklist.tmpl',
        'html'         => PHPWCMS_TEMPLATE . 'inc_default/html.tmpl',
        'filelist'     => PHPWCMS_TEMPLATE . 'inc_default/filelist.tmpl',
        'multimedia'   => PHPWCMS_TEMPLATE . 'inc_default/multimedia.tmpl',
        'code'         => PHPWCMS_TEMPLATE . 'inc_default/code.tmpl',
        'search'       => PHPWCMS_TEMPLATE . 'inc_default/search.tmpl',
        'flashplayer'  => PHPWCMS_TEMPLATE . 'inc_default/flashplayer.tmpl',
        'images'       => PHPWCMS_TEMPLATE . 'inc_default/images.tmpl',
        'imagespecial' => PHPWCMS_TEMPLATE . 'inc_default/imagespecial.tmpl',
        'tabs'         => PHPWCMS_TEMPLATE . 'inc_default/tabs.tmpl',
        'news'         => PHPWCMS_TEMPLATE . 'inc_default/news.tmpl',
        'teaser'       => PHPWCMS_TEMPLATE . 'inc_default/teaser.tmpl',
        'guestbook'    => PHPWCMS_TEMPLATE . 'inc_default/guestbook.tmpl',
        'rssfeed'      => PHPWCMS_TEMPLATE . 'inc_default/rssfeed.tmpl',
        'reference'    => PHPWCMS_TEMPLATE . 'inc_default/reference.tmpl',
        // 'linkemail', 'felogin', 'recipe' and 'faq' have no inc_default/* file
        // of their own (checked: none exists) - "duplicate Standard" is
        // unavailable for them, which the code below already handles gracefully.
        'articlesummary/list'    => PHPWCMS_TEMPLATE . 'inc_default/article_summary_list.tmpl',
        'articlesummary/article' => PHPWCMS_TEMPLATE . 'inc_default/article_summary.tmpl',
    );

    $cnt_tmpl_dir  = isset($_REQUEST['dir']) ? (string) $_REQUEST['dir'] : '';
    $cnt_tmpl_file = isset($_REQUEST['file']) ? sanitize_template_name($_REQUEST['file']) : '';

    if (!in_array($cnt_tmpl_dir, $cnt_tmpl_dirs, true) && !cnt_tmpl_custom_dir_valid($cnt_tmpl_dir)) {
        echo json_encode(array('error' => 'invalid'));
        exit;
    }

    // destination is always the content-part's own template directory, whichever
    // template (including "Standard") is being duplicated
    $cnt_tmpl_base = cnt_tmpl_module_base($cnt_tmpl_dir) ?? (PHPWCMS_TEMPLATE . 'inc_cntpart/' . $cnt_tmpl_dir);

    if ($cnt_tmpl_file === '') {
        // Defensive lookup (not a plain array access) so that a future $cnt_tmpl_dirs
        // entry without a mapped default source fails safely instead of a PHP notice.
        $cnt_tmpl_default_file = $cnt_tmpl_default_src[$cnt_tmpl_dir] ?? cnt_tmpl_module_default_src($cnt_tmpl_dir);
        if ($cnt_tmpl_default_file === null || !is_file($cnt_tmpl_default_file)) {
            echo json_encode(array('error' => 'source_missing'));
            exit;
        }
        $cnt_tmpl_src = $cnt_tmpl_default_file;
        $cnt_tmpl_ext = pathinfo($cnt_tmpl_src, PATHINFO_EXTENSION);
    } else {
        $cnt_tmpl_src = $cnt_tmpl_base . '/' . $cnt_tmpl_file;
        if (!path_is_within($cnt_tmpl_src, $cnt_tmpl_base) || !is_file($cnt_tmpl_src)) {
            echo json_encode(array('error' => 'source_missing'));
            exit;
        }
        $cnt_tmpl_ext = pathinfo($cnt_tmpl_file, PATHINFO_EXTENSION);
    }

    // always keep the source file's own extension - strip anything the user typed
    $cnt_tmpl_new_raw = isset($_REQUEST['newname']) ? (string) $_REQUEST['newname'] : '';
    $cnt_tmpl_new_raw = preg_replace('/\.(html?|php|inc|tmpl)$/i', '', trim($cnt_tmpl_new_raw));
    $cnt_tmpl_new_base = sanitize_template_name($cnt_tmpl_new_raw);

    if ($cnt_tmpl_new_base === '') {
        echo json_encode(array('error' => 'invalid_name'));
        exit;
    }

    $cnt_tmpl_new_file = $cnt_tmpl_new_base . ($cnt_tmpl_ext !== '' ? '.' . $cnt_tmpl_ext : '');
    $cnt_tmpl_new_full = $cnt_tmpl_base . '/' . $cnt_tmpl_new_file;

    if (!path_is_within($cnt_tmpl_new_full, $cnt_tmpl_base)) {
        echo json_encode(array('error' => 'invalid_name'));
        exit;
    }

    if (is_file($cnt_tmpl_new_full)) {
        echo json_encode(array('error' => 'exists'));
        exit;
    }

    $cnt_tmpl_source_content = read_textfile($cnt_tmpl_src);

    if ($cnt_tmpl_source_content === false || !write_textfile($cnt_tmpl_new_full, $cnt_tmpl_source_content)) {
        echo json_encode(array('error' => 'write_failed'));
        exit;
    }

    echo json_encode(array('success' => true, 'file' => $cnt_tmpl_new_file));

} elseif ($action == 'cntcreate') {

    // Create a brand-new, empty content-part template file in the content-part's
    // own template directory, so an admin can start from scratch instead of
    // duplicating an existing one. Restricted to backend admins.
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION["wcs_user_admin"])) {
        echo json_encode(array('error' => 'forbidden'));
        exit;
    }

    // dir => default extension used for newly created files
    $cnt_tmpl_dirs = array(
        'wysiwyg'      => 'tmpl', 'plaintext'    => 'tmpl', 'imagetext'   => 'tmpl',
        'imagetable'   => 'tmpl', 'linkemail'    => 'tmpl', 'bulletlist'  => 'tmpl',
        'linklist'     => 'tmpl', 'html'         => 'tmpl', 'filelist'    => 'tmpl',
        'multimedia'   => 'tmpl', 'code'         => 'tmpl', 'search'      => 'tmpl',
        'flashplayer'  => 'tmpl', 'felogin'      => 'tmpl', 'images'      => 'tmpl',
        'imagespecial' => 'tmpl', 'tabs'         => 'tmpl', 'news'        => 'tmpl',
        'teaser'       => 'tmpl', 'guestbook'    => 'tmpl', 'rssfeed'     => 'tmpl',
        'recipe'       => 'tmpl', 'faq'          => 'tmpl', 'reference'   => 'tmpl',
        'map'          => 'tmpl', 'custom'       => 'tmpl',
        'articlesummary/list' => 'tmpl', 'articlesummary/article' => 'tmpl',
        // Module content parts: each module's own template file convention -
        // the glossary module's are .tmpl (matching its other templates, see
        // include/inc_module/mod_glossary/template/), the shop module's are
        // .html (matching de.html/default.html/en.html, see
        // include/inc_module/mod_shop/template/).
        'module/glossary' => 'tmpl', 'module/shop' => 'html',
    );

    $cnt_tmpl_dir = isset($_REQUEST['dir']) ? (string) $_REQUEST['dir'] : '';

    if (isset($cnt_tmpl_dirs[$cnt_tmpl_dir])) {
        $cnt_tmpl_ext = $cnt_tmpl_dirs[$cnt_tmpl_dir];
    } elseif (cnt_tmpl_custom_dir_valid($cnt_tmpl_dir)) {
        // a Custom Content Part's own template subfolder (inc_cntpart/custom/<cpt_key>/)
        // isn't a fixed array entry (see cnt_tmpl_custom_dir_valid()), but is just as
        // valid a target as the 'custom' root itself - same default extension
        $cnt_tmpl_ext = 'tmpl';
    } else {
        echo json_encode(array('error' => 'invalid'));
        exit;
    }
    $cnt_tmpl_new_raw = isset($_REQUEST['newname']) ? (string) $_REQUEST['newname'] : '';
    $cnt_tmpl_new_raw = preg_replace('/\.(html?|php|inc|tmpl)$/i', '', trim($cnt_tmpl_new_raw));
    $cnt_tmpl_new_base = sanitize_template_name($cnt_tmpl_new_raw);

    if ($cnt_tmpl_new_base === '') {
        echo json_encode(array('error' => 'invalid_name'));
        exit;
    }

    $cnt_tmpl_base = cnt_tmpl_module_base($cnt_tmpl_dir) ?? (PHPWCMS_TEMPLATE . 'inc_cntpart/' . $cnt_tmpl_dir);
    $cnt_tmpl_new_file = $cnt_tmpl_new_base . '.' . $cnt_tmpl_ext;
    $cnt_tmpl_new_full = $cnt_tmpl_base . '/' . $cnt_tmpl_new_file;

    if (!path_is_within($cnt_tmpl_new_full, $cnt_tmpl_base)) {
        echo json_encode(array('error' => 'invalid_name'));
        exit;
    }

    // a Custom Content Part's own template subfolder may not exist yet (it's
    // created on demand, not shipped) - $cnt_tmpl_dir is validated above, either
    // against the static whitelist or cnt_tmpl_custom_dir_valid(), so it's safe
    // to create here. Every other, static content-part type's directory already
    // ships with the installation, so this never fires for them.
    if (!is_dir($cnt_tmpl_base) && cnt_tmpl_custom_dir_valid($cnt_tmpl_dir)) {
        @mkdir($cnt_tmpl_base, 0755, true);
    }

    if (is_file($cnt_tmpl_new_full)) {
        echo json_encode(array('error' => 'exists'));
        exit;
    }

    if (!write_textfile($cnt_tmpl_new_full, '')) {
        echo json_encode(array('error' => 'write_failed'));
        exit;
    }

    echo json_encode(array('success' => true, 'file' => $cnt_tmpl_new_file));

} elseif ($action == 'cntusage') {

    // Report which (non-trashed) content parts currently use a given
    // content-part template file - used by the frontend to decide, *before*
    // showing a delete confirmation, whether deletion is even possible, and
    // to list exactly where it is used if not.
    // Restricted to backend admins - see action "cntform" for the read side.
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION["wcs_user_admin"])) {
        echo json_encode(array('error' => 'forbidden'));
        exit;
    }

    // dir => acontent_type. 'custom' (type 60, Custom Content Part) is deliberately
    // included here too, unlike the 7 types in cntdelete's comment below - its
    // template filename IS reliably stored in acontent_template (see
    // cnt60.sql.inc.php), so it gets this feature's normal, reliable usage check.
    // Its per-CPT subfolder variant ('custom/<cpt_key>') isn't a fixed array entry
    // (see cnt_tmpl_custom_dir_valid() below) but is handled the same way.
    $cnt_tmpl_dirs = array(
        'wysiwyg'      => 14,
        'plaintext'    => 0,
        'imagetext'    => 1,
        'imagetable'   => 2,
        'linkemail'    => 3,
        'bulletlist'   => 4,
        'linklist'     => 5,
        'html'         => 6,
        'filelist'     => 7,
        'multimedia'   => 9,
        'code'         => 11,
        'search'       => 13,
        'flashplayer'  => 25,
        'felogin'      => 28,
        'images'       => 29,
        'imagespecial' => 31,
        'tabs'         => 32,
        'news'         => 33,
        'custom'       => 60,
    );

    $cnt_tmpl_dir  = isset($_REQUEST['dir']) ? (string) $_REQUEST['dir'] : '';
    $cnt_tmpl_file = isset($_REQUEST['file']) ? sanitize_template_name($_REQUEST['file']) : '';

    if (isset($cnt_tmpl_dirs[$cnt_tmpl_dir])) {
        $cnt_tmpl_cnt_type = $cnt_tmpl_dirs[$cnt_tmpl_dir];
    } elseif (cnt_tmpl_custom_dir_valid($cnt_tmpl_dir)) {
        $cnt_tmpl_cnt_type = 60;
    } else {
        $cnt_tmpl_cnt_type = null;
    }

    if ($cnt_tmpl_cnt_type === null || $cnt_tmpl_file === '') {
        echo json_encode(array('error' => 'invalid'));
        exit;
    }

    $cnt_tmpl_match_value = $cnt_tmpl_cnt_type === 60 ? cnt_tmpl_custom_match_value($cnt_tmpl_dir, $cnt_tmpl_file) : $cnt_tmpl_file;
    $sql  = "SELECT ar.article_title AS article_title, ar.article_id AS article_id, ac.acontent_id AS acontent_id ";
    $sql .= "FROM " . DB_PREPEND . "articlecontent ac ";
    $sql .= "INNER JOIN " . DB_PREPEND . "article ar ON ar.article_id = ac.acontent_aid ";
    $sql .= "WHERE ac.acontent_type = " . (int) $cnt_tmpl_cnt_type . " AND ac.acontent_trash = 0 ";
    $sql .= "AND ar.article_deleted = 0 AND ac.acontent_template = " . _dbEscape($cnt_tmpl_match_value) . " ";
    $sql .= "ORDER BY ar.article_title ASC";
    $cnt_tmpl_usage_rows = _dbQuery($sql);

    $cnt_tmpl_usage_items = array();
    if (!empty($cnt_tmpl_usage_rows) && isset($cnt_tmpl_usage_rows[0]['article_id'])) {
        foreach ($cnt_tmpl_usage_rows as $cnt_tmpl_usage_row) {
            $cnt_tmpl_usage_items[] = array(
                'article_id'    => (int) $cnt_tmpl_usage_row['article_id'],
                'acontent_id'   => (int) $cnt_tmpl_usage_row['acontent_id'],
                'article_title' => (string) $cnt_tmpl_usage_row['article_title'],
                'url'           => PHPWCMS_URL . 'phpwcms.php?' . get_token_get_string()
                                    . '&do=articles&p=2&s=1&aktion=2&id=' . (int) $cnt_tmpl_usage_row['article_id']
                                    . '&acid=' . (int) $cnt_tmpl_usage_row['acontent_id'],
            );
        }
    }

    echo json_encode(array('success' => true, 'count' => count($cnt_tmpl_usage_items), 'items' => $cnt_tmpl_usage_items));

} elseif ($action == 'cntdelete') {

    // Delete a content-part template file, but only if no (non-trashed) content
    // part still uses it - refuse instead of leaving dangling references.
    // Restricted to backend admins - see action "cntform" for the read side.
    header('Content-Type: application/json; charset=utf-8');

    if (empty($_SESSION["wcs_user_admin"])) {
        echo json_encode(array('error' => 'forbidden'));
        exit;
    }

    // dir => acontent_type, needed for the "still in use" check below.
    // 'teaser', 'guestbook', 'rssfeed', 'recipe', 'faq', 'reference' and 'map'
    // are included here too so deletion itself works for them, but NOT in the
    // $cnt_tmpl_dirs of action "cntusage" above - these 7 types don't store
    // their selected template filename in acontent_template (only inside a
    // serialized acontent_form blob), so the SQL check right below would
    // always find 0 rows for them regardless of actual usage. The frontend
    // knows this (see render_cnt_template_editor_links()'s $usage_reliable
    // flag) and skips calling "cntusage" for them entirely, warning the user
    // to check manually instead of showing a falsely reassuring "not in use".
    $cnt_tmpl_dirs = array(
        'wysiwyg'      => 14,
        'plaintext'    => 0,
        'imagetext'    => 1,
        'imagetable'   => 2,
        'linkemail'    => 3,
        'bulletlist'   => 4,
        'linklist'     => 5,
        'html'         => 6,
        'filelist'     => 7,
        'multimedia'   => 9,
        'code'         => 11,
        'search'       => 13,
        'flashplayer'  => 25,
        'felogin'      => 28,
        'images'       => 29,
        'imagespecial' => 31,
        'tabs'         => 32,
        'news'         => 33,
        'teaser'       => 8,
        'guestbook'    => 18,
        'rssfeed'      => 22,
        'recipe'       => 26,
        'faq'          => 27,
        'reference'    => 50,
        'map'          => 51,
        // 'custom' (type 60) is NOT grouped with the 7 above despite being in the
        // same array - unlike them, its usage check right below IS reliable (see
        // the comment on 'custom' in action "cntusage" above), this entry is only
        // here so cntdelete's own dir-whitelist check accepts it, same as every
        // other type.
        'custom'       => 60,
        // Article-level templates (article summary "listing"/"detail") are not a
        // content-part type at all - their selected filename lives in the article
        // table's serialized article_image column, not articlecontent.acontent_template,
        // so the safety-net query below (same as for every acontent_type above)
        // cannot check them. Marked with `false` (not a valid acontent_type, and
        // deliberately distinct from `null` - the "unknown dir" sentinel just below)
        // and handled as its own case right after. Same situation, and same accepted
        // trade-off, as the 7 retrofitted content-part types above: the client-side
        // warning modal is their only safeguard (see render_cnt_template_editor_links()).
        'articlesummary/list'    => false,
        'articlesummary/article' => false,
        // Module content parts (type 30): same trade-off as the 7 types above
        // and for the same reason - their selected template filename lives in
        // the serialized acontent_form blob, not acontent_template, so this
        // type's "in use" safety-net query is inert (always 0) for them too.
        // Marked with the real acontent_type (30, same for every module) rather
        // than `false` only so the dir-whitelist check below accepts them the
        // same way as every other type; it changes nothing about the query's
        // reliability.
        'module/glossary' => 30,
        'module/shop'     => 30,
    );

    $cnt_tmpl_dir  = isset($_REQUEST['dir']) ? (string) $_REQUEST['dir'] : '';
    $cnt_tmpl_file = isset($_REQUEST['file']) ? sanitize_template_name($_REQUEST['file']) : '';

    if (array_key_exists($cnt_tmpl_dir, $cnt_tmpl_dirs)) {
        $cnt_tmpl_cnt_type = $cnt_tmpl_dirs[$cnt_tmpl_dir];
    } elseif (cnt_tmpl_custom_dir_valid($cnt_tmpl_dir)) {
        $cnt_tmpl_cnt_type = 60;
    } else {
        $cnt_tmpl_cnt_type = null;
    }

    if ($cnt_tmpl_cnt_type === null || $cnt_tmpl_file === '') {
        echo json_encode(array('error' => 'invalid'));
        exit;
    }

    $cnt_tmpl_base = cnt_tmpl_module_base($cnt_tmpl_dir) ?? (PHPWCMS_TEMPLATE . 'inc_cntpart/' . $cnt_tmpl_dir);
    $cnt_tmpl_full = $cnt_tmpl_base . '/' . $cnt_tmpl_file;

    if (!path_is_within($cnt_tmpl_full, $cnt_tmpl_base) || !is_file($cnt_tmpl_full)) {
        echo json_encode(array('error' => 'source_missing'));
        exit;
    }

    if ($cnt_tmpl_cnt_type === false) {
        // see the doc comment on 'articlesummary/list'/'articlesummary/article' above
        $cnt_tmpl_usage_count = 0;
    } else {
        $cnt_tmpl_match_value = $cnt_tmpl_cnt_type === 60 ? cnt_tmpl_custom_match_value($cnt_tmpl_dir, $cnt_tmpl_file) : $cnt_tmpl_file;
        $sql  = "SELECT COUNT(*) AS cnt FROM " . DB_PREPEND . "articlecontent ";
        $sql .= "WHERE acontent_type = " . (int) $cnt_tmpl_cnt_type . " AND acontent_trash = 0 ";
        $sql .= "AND acontent_template = " . _dbEscape($cnt_tmpl_match_value);
        $cnt_tmpl_usage = _dbQuery($sql);
        $cnt_tmpl_usage_count = isset($cnt_tmpl_usage[0]['cnt']) ? (int) $cnt_tmpl_usage[0]['cnt'] : 0;
    }

    if ($cnt_tmpl_usage_count > 0) {
        echo json_encode(array('error' => 'in_use', 'count' => $cnt_tmpl_usage_count));
        exit;
    }

    if (!@unlink($cnt_tmpl_full)) {
        echo json_encode(array('error' => 'delete_failed'));
        exit;
    }

    echo json_encode(array('success' => true));

} elseif ($action == 'list') {
    echo '<h2>Sites containing this template:</h2><p class="tmpl_menu">';
    $sql =  "SELECT DISTINCT ar.article_title, ar.article_id, ac.acontent_id FROM ".DB_PREPEND."articlecontent ac ";
    $sql .= "INNER JOIN " . DB_PREPEND . "article ar ON ";
    $sql .= "ar.article_id = ac.acontent_aid ";
    $sql .= "WHERE ac.acontent_type="._dbEscape($ctnid)." AND acontent_trash=0 AND article_deleted = 0 AND ";
    if ($ctnid == '8') {
        $sql .= ' acontent_form LIKE ' . _dbEscapeLike($ctntemplate);
    } else {
        $sql .= ' acontent_template = ' . _dbEscape($ctntemplate);
    }


    $data = _dbQuery($sql);
    if(isset($data[0]['article_id'])) {
        foreach($data as $crow) {
            echo '<a href="phpwcms.php?'.get_token_get_string().'&do=articles&p=2&s=1&aktion=2&id='.$crow[1].'&acid='.$crow[2].'" target=_blank>'.$crow[0].' <i class="fa-solid fa-pencil-alt text-primary ms-1"></i></a><br>';
        }
    }

    echo '</p>';
}
