<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// get article details
function get_article_data($aid) {
    $sql  = "SELECT article_id, article_cid, article_title, article_subtitle, article_alias, article_aktiv, article_public, article_uid, article_lang, ";
    $sql .= "date_format(article_tstamp, '".$GLOBALS['BL']['be_sqlshortdatetime']."') AS article_date ";
    $sql .= 'FROM '.DB_PREPEND.'article WHERE article_deleted=0 AND   article_id = ' . intval($aid) . ' LIMIT 1';

    $data = _dbQuery($sql);
    return $data[0];
}

function struct_list($id, $copy_article_content, $cut_article_content, $copy_id, $copy_article, $cut_id, $cut_article, $listmode=1, $forbid_cut=0, $forbid_copy=0, $counter=0) {

    $counter++;
    $sql  = "SELECT t1.*, t2.template_default, t2.template_name, t2.template_trash FROM ".DB_PREPEND."articlecat t1 ";
    $sql .= "LEFT JOIN ".DB_PREPEND."template t2 ON t1.acat_template=t2.template_id ";
    $sql .= "WHERE acat_trash=0 AND acat_struct=".intval($id)." AND acat_id!=0 ORDER BY acat_sort";

    $struct = _dbQuery($sql);

    if(isset($struct[0]['acat_id'])) {
        $count_row = count($struct);

        echo '<ul class="struct-children" data-pid="' . (int) $id . '">' . LF;
        foreach($struct as $key => $value) {
            struct_levellist($struct, $key, $counter, $copy_article_content, $cut_article_content, $copy_id, $copy_article, $cut_id, $forbid_cut, $forbid_copy, $listmode, $cut_article, $count_row);
        }
        echo '</ul>' . LF;
    }
}

function struct_levellist($struct, $key, $counter, $copy_article_content, $cut_article_content, $copy_id, $copy_article, $cut_id, $forbid_cut, $forbid_copy, $listmode, $cut_article, $count_row) {


    global $BL;

    $page_val       = $listmode ? "do=articles&amp;p=0" : "do=articles";
    $child_count    = get_root_childcount($struct[$key]["acat_id"]);
    $child_sort     = (($child_count+1)*10);

    $forbid_cut     = $struct[$key]["acat_struct"] == $cut_id || $forbid_cut ? 1 : 0;
    $forbid_copy    = $struct[$key]["acat_struct"] == $copy_id || $forbid_copy ? 1 : 0;

    $an = html($struct[$key]["acat_name"]);
    $a  = '<li class="struct-node scroll-anchor" id="struct_' . $struct[$key]["acat_id"] . '" data-id="' . $struct[$key]["acat_id"] . '" data-pid="' . $struct[$key]["acat_struct"] . '" data-sort="' . $struct[$key]["acat_sort"] . '" data-type="struct" style="--depth:' . (int) $counter . '">' . LF;
    $a .= '<div class="struct-row hover-success bg-row-grey-medium">' . LF;
    $a .= '<div class="struct-row-label text-nowrap">' . LF;
    $a .= ($child_count) ? '<a href="phpwcms.php?' . $page_val . '&amp;open=' . rawurlencode($struct[$key]["acat_id"] . ':' . ((!empty($_SESSION["structure"][$struct[$key]["acat_id"]])) ? 0 : 1)) . '#struct_' . $struct[$key]["acat_id"] . '">' : '';

    $a .= '<i class="fa-solid fa-caret-' . (($child_count) ? (empty($_SESSION["structure"][$struct[$key]["acat_id"]]) ? 'right' : 'down') : 'right') . ' fa-fw" aria-hidden="true"></i>' . (($child_count) ? '</a>' : '');

    $info  = '<table class="text-start">';
    $info .= '<tr><td>ID:</td><td><b>' . $struct[$key]["acat_id"] . '</b></td></tr>';
    $info .= '<tr><td>' . html($BL['be_alias']) . ':</td><td>' . html($struct[$key]["acat_alias"]) . '</td></tr>';
    $info .= '<tr><td>' . $BL['be_cnt_sortvalue'] . ':</td><td>' . $struct[$key]["acat_sort"] . '</td></tr>';
    $info .= '<tr><td>' . $BL['be_admin_struct_template'] . ':</td><td>';
    if(empty($struct[$key]['template_trash'])) {
        $info .= html($struct[$key]["template_name"]);
        if($struct[$key]["template_default"]) {
            $info .= ' (' . html($BL['be_admin_tmpl_default']) . ')';
        }
    } else {
        $info .= html($BL['be_admin_tmpl_default']);
    }
    $info .= '</td></tr>';
    $info .= '<tr><td>' . $BL['be_onepage_id'] . ':</td><td>' . ($struct[$key]["acat_onepage"] ? $BL['be_yes'] : $BL['be_no']) . '</td></tr>';
    $info .= '</table>';

    $a .= '<i class="fa-solid fa-folder';
    if($struct[$key]["acat_regonly"]) {
        $a .= '-lock';
    }
    $a .= ' fa-fw" aria-hidden="true" data-bs-toggle="tooltip" data-bs-html="true" title="' . html($info, true) . '"></i>';

    $a .= '<strong><a href="';
    $a .= rel_url(array('phpwcms-preview' => 1), array(), empty($struct[$key]["acat_alias"]) ? 'id=' . $struct[$key]["acat_id"] : $struct[$key]["acat_alias"]);
    $a .= '" target="_blank" data-bs-toggle="tooltip" title="' . $BL['be_func_struct_preview'] . ': ' . $an . '">';
    $a .= $an . '</a></strong></div>' . LF;
    $a .= '<div class="struct-row-actions text-nowrap text-end">' . LF;
    if (!empty($struct[$key]['acat_lang'])) {
        $a .= '<span class="me-3 fi fi-' . $struct[$key]['acat_lang'] . '" data-bs-toggle="tooltip" title="' . $struct[$key]['acat_lang'] . '"></span>';
    }

    $a .= listmode_edits($listmode, $struct, $key, $struct[$key]["acat_name"], $copy_article_content, $cut_article_content, $copy_article, $copy_id, $cut_article, $cut_id, $forbid_cut, $forbid_copy, $count_row, $child_sort);

    $a .= '</div>' . LF . '</div>' . LF;
    echo $a;

    if(isset($_SESSION["structure"][$struct[$key]["acat_id"]]) && $_SESSION["structure"][$struct[$key]["acat_id"]]) {

        if(!$listmode) {
            struct_articlelist($struct[$key]["acat_id"], $counter+1, $copy_article_content, $cut_article_content, $copy_article, $cut_article, $struct[$key]["acat_order"]);
        }
        struct_list($struct[$key]["acat_id"], $copy_article_content, $cut_article_content, $copy_id, $copy_article, $cut_id, $cut_article, $listmode, $forbid_cut, $forbid_copy, $counter);

    }

    echo '</li>' . LF;
}

function get_root_childcount($id) {

    // get amount of active child levels
    $id = intval($id);

    $p1_count = _dbQuery("SELECT COUNT(*) FROM ".DB_PREPEND."articlecat WHERE acat_trash=0 AND acat_struct=".$id." AND acat_id!=0", 'COUNT');
    $p2_count = _dbQuery("SELECT COUNT(*) FROM ".DB_PREPEND."article WHERE article_deleted=0 AND article_cid=".$id, 'COUNT');

    return $p1_count + $p2_count;

}

function get_article_content_count($id) {

    return _dbQuery("SELECT COUNT(*) FROM ".DB_PREPEND."articlecontent WHERE acontent_trash=0 AND acontent_aid=".intval($id), 'COUNT');

}

function struct_articlelist($struct_id, $counter, $copy_article_content, $cut_article_content, $copy_article, $cut_article, $article_order=0) {

    global $BL;

    $article            = [];  // empty article array
    $sort_array         = [];  // empty array to store all sort values for the category
    $article_order      = intval($article_order);
    $max_article_count  = 0;
    $show_sort          = !$article_order || $article_order == 1 ? 1 : 0;
    $ao                 = get_order_sort($article_order);
    $count_article      = 0;
    $sbutton_string     = [];

    $sql  = "SELECT *, ";
    $sql .= "DATE_FORMAT(article_tstamp, '%Y-%m-%d %H:%i:%s') AS article_date ";
    $sql .= "FROM ".DB_PREPEND."article ";
    $sql .= "WHERE article_cid='".$struct_id."' AND article_deleted=0 ORDER BY ".$ao[2];

    $result = _dbQuery($sql);

    if(isset($result[0]['article_id'])) {

        // 1st get max count to know the last index ($max_article_count - 1)
        $max_article_count = count($result);

        // take all entryies and build new array with it
        foreach($result as $row) {

            $article[$count_article] = $row;
            if($row['article_sort'] > 0) {
                $sort_array[$count_article] = $row['article_sort'];
            }
            // count up for article array index
            $count_article++;
        }
    }

    // now check if all sort values are unique
    // if not do a re-sort for all articles

    if($max_article_count > count(array_unique($sort_array)) ) {
        $article = getArticleReSorted($struct_id, $article_order);
    }

    // reset article counter
    $count_article = 0;

    /*
     * now we know ALL articles and can run array index +/-
     * to set correct sorting UP and DOWN based on article
     * listing -> so the correct sort value is used
     */
    if($max_article_count) {
        echo '<ul class="article-children" data-cid="' . (int) $struct_id . '">' . LF;
    }
    foreach($article as $akey => $avalue) {

        // set up correct article sorting

        // can be sorted UP
        if($count_article == 0) {
            // this is the first in list -> so no sorting up possible
            // the sort up icon will be invisible
            $sort_up = false;
        } else {
            // this article has a pre entry
            // so use these by setting (current index - 1)
            $article[$akey]['sort_up'] = $article[$akey-1]['article_sort'];
            $sort_up = $show_sort;
        }

        // count up for article array index
        $count_article++;

        // can be sorted DOWN
        if($count_article == $max_article_count) {
            // this is the last in list -> so no sorting down possible
            // the sort up icon will be invisible
            $sort_down = false;
        } else {
            // this article has a follower
            // so use these by setting (current index + 1)
            $article[$akey]['sort_down'] = $article[$akey+1]['article_sort'];
            $sort_down = $show_sort;
        }

        $at = html($article[$akey]["article_title"]);

        if($cut_article == $article[$akey]["article_id"] ) {
            $a = '<li class="article-row bg-row-success-light scroll-anchor" id="article_' . $article[$akey]["article_id"] . '" data-id="' . $article[$akey]["article_id"] . '" data-cid="' . $article[$akey]["article_cid"] . '" data-sort="' . $article[$akey]["article_sort"] . '" data-type="article" style="--depth:' . (int) $counter . '">' . LF;
        } elseif($copy_article == $article[$akey]["article_id"]){
            $a = '<li class="article-row bg-row-success-light scroll-anchor" id="article_' . $article[$akey]["article_id"] . '" data-id="' . $article[$akey]["article_id"] . '" data-cid="' . $article[$akey]["article_cid"] . '" data-sort="' . $article[$akey]["article_sort"] . '" data-type="article" style="--depth:' . (int) $counter . '">' . LF;
        } else {
            $a = '<li class="article-row hover-success bg-row-alt-grey scroll-anchor" id="article_' . $article[$akey]["article_id"] . '" data-id="' . $article[$akey]["article_id"] . '" data-cid="' . $article[$akey]["article_cid"] . '" data-sort="' . $article[$akey]["article_sort"] . '" data-type="article" style="--depth:' . (int) $counter . '">' . LF;
        }

        $a .= '<div class="article-row-inner">' . LF;
        $a .= '<div class="struct-row-label text-nowrap">' . LF;

        $acontent_count = get_article_content_count($article[$akey]["article_id"]);
        if(article_is_writable_by_current_user($article[$akey]["article_uid"])) {
            $a .= ($acontent_count) ? '<a href="phpwcms.php?do=articles&amp;opena=' . rawurlencode($article[$akey]["article_id"] . ':' . ((!empty($_SESSION["structure"]["article"][$article[$akey]["article_id"]])) ? 0 : 1)) . '#article_' . $article[$akey]["article_id"] . '">' : '';
            $a .= '<i class="fa-solid fa-caret-' . (($acontent_count) ? ((!empty($_SESSION["structure"]["article"][ $article[$akey]["article_id"] ])) ? 'down' : 'right') : 'right');
            $a .= ' fa-fw" aria-hidden="true"></i>' . (($acontent_count) ? '</a>' : '');
        }

        $info = '<table class="text-start">';
        $info .= '<tr><td>'.$BL['be_func_struct_articleID'].':</td><td><b>'.$article[$akey]["article_id"].'</b></td></tr>';
        if(!empty($article[$akey]["article_alias"])) {
            $info .= '<tr><td>ALIAS:</td><td><b>'.html($article[$akey]["article_alias"]).'</b></td></tr>';
        }
        if(!empty($article[$akey]["article_begin"])) {
            $info .= '<tr><td>'.$BL['be_article_cnt_start'].':</td><td><b>';
            $info .= empty($article[$akey]["article_begin"]) ? $BL['be_not_set'] : phpwcms_strtotime($article[$akey]["article_begin"], $BL['be_longdatetime'], '&nbsp;');
            $info .= '</b></td></tr>';
        }
        if(!empty($article[$akey]["article_end"])) {
            $info .= '<tr><td>'.$BL['be_article_cnt_end'].':</td><td><b>';
            $info .= empty($article[$akey]["article_end"]) ? $BL['be_not_set'] : phpwcms_strtotime($article[$akey]["article_end"], $BL['be_longdatetime'], '&nbsp;');
            $info .= '</b></td></tr>';
        }
        $info .= '<tr><td>'.$BL['be_cnt_sortvalue'].':</td><td>'.$article[$akey]["article_sort"].'</td></tr>';
        if(isset($article[$akey]["article_end"])) {
            $info .= '<tr><td>'.$BL['be_priorize'].':</td><td>'.$article[$akey]["article_priorize"].'</td></tr>';
        }
        $info .= '</table>';

        $a .= '<i class="fa-solid fa-file fa-fw" aria-hidden="true" data-bs-html="true" data-bs-toggle="tooltip" title="' . html($info, true) . '"></i>' . LF;
        $a .= '<a href="';
        $a .= rel_url(array('phpwcms-preview' => 1), array(), empty($article[$akey]["article_alias"]) ? 'aid=' . $article[$akey]["article_id"] : $article[$akey]["article_alias"]);
        $a .= '" target="_blank" data-bs-toggle="tooltip" title="' . $BL['be_func_struct_preview'] . ': ' . $at . '">';
        $a .= $at . '</a></div>' . LF;
        $a .= '<div class="struct-row-actions text-nowrap text-end">';
        if (!empty($article[$akey]["article_lang"])) {
            $a .= '<span class="me-3 fi fi-' . $article[$akey]["article_lang"] . '" data-bs-toggle="tooltip" title="' . $article[$akey]["article_lang"] . '"></span>';
        }
        if($cut_article_content) {
            $a .= '<a class="btn btn-sm btn-warning me-1" href="include/inc_act/act_structure.php?do='.rawurlencode('7|'.$cut_article_content.'|'.$article[$akey]["article_id"].'|-10');
            $a .= '" data-bs-toggle="tooltip" title="'.$BL['be_func_content_paste0'];
            $a .= "\"><i class=\"fa-solid fa-arrow-down\" aria-hidden=\"true\"></i></a>";
        } elseif($copy_article_content) {
            $a .= '<a class="btn btn-sm btn-warning me-1" href="include/inc_act/act_structure.php?do='.rawurlencode('8|'.$copy_article_content.'|'.$article[$akey]["article_id"].'|-10');
            $a .= '" data-bs-toggle="tooltip" title="'.$BL['be_func_content_paste0'];
            $a .= "\"><i class=\"fa-solid fa-arrow-down\" aria-hidden=\"true\"></i></a>";
        }

        $a .= '<div class="btn-group btn-group-sm btn-group-outer" role="group" aria-label="group'.$article[$akey]["article_id"].'">';
        //edit article
        if(article_is_writable_by_current_user($article[$akey]["article_uid"])) {
          $a .= '<a class="btn btn-sm btn-blue" role="button" data-bs-toggle="tooltip" title="'.$BL['be_func_struct_edit'].' ['.$at.']" href="phpwcms.php?do=articles&amp;p=2&amp;s=1&amp;id='.$article[$akey]["article_id"].'"><i class="fa-solid fa-pencil-alt fa-fw"></i></a>';
        } else {
          $a .= '<span class="btn btn-sm btn-blue disabled" role="button" aria-disabled="true" data-bs-toggle="tooltip" title="'.$BL['be_func_struct_edit'].' ['.$at.']"><i class="fa-solid fa-pencil-alt fa-fw"></i></span>';
        }
        $a .= '<div class="btn-group btn-group-sm" role="group">';
        $a .= '<a class="btn btn-sm btn-blue darken dropdown-toggle" role="button" href="#" id="dropdownAcontentLink'.$article[$akey]["article_id"].'" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">'.$GLOBALS['BL']['be_func_struct_more_action'].'</a>';

        $a .= '<div class="dropdown-menu" aria-labelledby="dropdownAcontentLink'.$article[$akey]["article_id"].'">';
        $a .= '<h6 class="dropdown-header">'.$at.'</h6>';
        //copy article
        if(has_admin_permission('artstruc')) {
            $a .= '<a class="dropdown-item" href="phpwcms.php?do=articles&amp;acopy='.$article[$akey]["article_id"].'">';
            $a .= '<i class="fa-solid fa-copy fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_copy'].'</a>';
        }
        //cut article
        $a .= '<a class="dropdown-item" href="phpwcms.php?do=articles&amp;acut='.$article[$akey]["article_id"].'">';
        $a .= '<i class="fa-solid fa-cut fa-fw disabled" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_cut'].'</a>';
        //sort article up
        if($sort_up) {
          $a .= '<a class="dropdown-item" href="include/inc_act/act_structure.php?do=4%7C'.$article[$akey]["article_id"] . '%7C' . $article[$akey]['sort_up'] . '%7C'.$article[$akey-1]["article_id"] . '%7C' . $article[$akey]['article_sort'].'"><i class="fa-solid fa-caret-up fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_sort_up'].'</a>';
        }
        //sort article up
        if($sort_down) {
          $a .= '<a class="dropdown-item" href="include/inc_act/act_structure.php?do=4%7C'.$article[$akey]["article_id"] . '%7C' . $article[$akey]['sort_down'] . '%7C'.$article[$akey+1]["article_id"] . '%7C' . $article[$akey]['article_sort'].'"><i class="fa-solid fa-caret-down fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_sort_down'].'</a>';
        }
        //delete article
        if(article_is_writable_by_current_user($article[$akey]["article_uid"])) {
          $a .= '<a class="dropdown-item confirm-link" href="include/inc_act/act_articlecontent.php?do=1,'.$article[$akey]["article_id"].'"';
          $a .= " data-confirm-type=\"danger\" data-confirm-action=\"".html($GLOBALS['BL']['modal_delete'])."\" data-confirm=\"".confirm_text($GLOBALS['BL']['be_func_struct_del_jsmsg']." [".$article[$akey]["article_title"]."]")."\">";
          $a .= '<i class="fa-regular fa-trash-alt fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_article_cnt_delpart'].'</a>';
        } else {
          $a .= '<span class="dropdown-item disabled" aria-disabled="true"><i class="fa-regular fa-trash-alt fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_article_cnt_delpart'].'</span>';
        }
        $a .= '</div></div>';
        if(article_is_writable_by_current_user($article[$akey]["article_uid"])) {
          $a .= '<button id="abtnarticle' . $article[$akey]["article_id"] . '" class="btn fa btn-sm visible ' . ($article[$akey]["article_aktiv"] == 0 ? 'btn-warning' : 'btn-success') . '" data-id="' . $article[$akey]["article_id"] . '" data-type="article" data-table="article" data-field="article_aktiv" data-fieldid="article_id" data-bs-toggle="tooltip" title="' . $BL['be_fprivfunc_cactivefile'] . '"><i class="fa-solid ' . ($article[$akey]["article_aktiv"] == 0 ? 'fa-eye-slash' : 'fa-eye') . ' fa-fw" aria-hidden="true"></i></button>';
        } else {
          $a .= '<span class="btn fa btn-sm visible btn-secondary disabled" role="button" aria-disabled="true" data-bs-toggle="tooltip" title="' . $BL['be_fprivfunc_cactivefile'] . '"><i class="fa-solid ' . ($article[$akey]["article_aktiv"] == 0 ? 'fa-eye-slash' : 'fa-eye') . ' fa-fw" aria-hidden="true"></i></span>';
        }
        $a .= '</div>' . LF . '</div>' . LF . '</div>' . LF;
        echo $a;

        $sql  = "SELECT acontent_id, acontent_sorting, acontent_trash, acontent_block FROM ".DB_PREPEND."articlecontent ";
        $sql .= "WHERE acontent_aid=".$article[$akey]["article_id"]." ORDER BY acontent_block, acontent_sorting, acontent_id";

        $result = _dbQuery($sql);
        //Sort counter
        $sc = 0;
        $scc = 0;

        if(isset($result[0]['acontent_id'])) {
            foreach($result as $row) {
                $scc++;
                if($row['acontent_trash'] == 0) {
                    $sc++;
                    $sbutton[$sc]["id"]    = $row['acontent_id'];
                    $sbutton[$sc]["sort"]  = $row['acontent_sorting'];
                    $sbutton[$sc]["block"] = $row['acontent_block'];
                }
            }
        }

        if(article_is_writable_by_current_user($article[$akey]["article_uid"])) {
            if(isset($_SESSION["structure"]["article"][$article[$akey]["article_id"]]) && $_SESSION["structure"]["article"][$article[$akey]["article_id"]]) {
                struct_articlecontentlist($article, $akey, $copy_article_content, $cut_article_content, $counter, $sbutton_string);
            }
        }

        echo '</li>' . LF;

    }

    if($max_article_count) {
        echo '</ul>' . LF;
    }
}

function struct_articlecontentlist($article, $akey, $copy_article_content, $cut_article_content, $counter, $sbutton_string){

    $a    = '';

    $sql  = "SELECT * FROM ".DB_PREPEND."articlecontent ";
    $sql .= "WHERE acontent_aid=".$article[$akey]["article_id"]." AND acontent_trash=0 ";
    $sql .= "ORDER BY acontent_block, acontent_sorting, acontent_id";

    $result = _dbQuery($sql);

    if(isset($result[0]['acontent_id'])) {

        foreach($result as $article_content) {

            // if type of content part not enabled available
            if(!isset($GLOBALS['wcs_content_type'][ $article_content["acontent_type"] ]) || ($article_content['acontent_type'] == 30 && !isset($GLOBALS['phpwcms']['modules'][$article_content["acontent_module"]]))) {
                continue;
            }

            $info = '<table class="text-start"><tr><td>ID:</td><td>'.$article_content["acontent_id"].'</td></tr>';
            if($article_content['acontent_title']) {
                $info .= '<tr><td>' . html($GLOBALS['BL']['be_article_cnt_ctitle']).':</td><td>'.html($article_content['acontent_title']).'</td></tr>';
            }
            if($article_content['acontent_subtitle']) {
                $info .= '<tr><td>' . html($GLOBALS['BL']['be_article_asubtitle']).':</td><td>'.html($article_content['acontent_subtitle']).'</td></tr>';
            }
            if($article_content["acontent_comment"]) {
                $info .= '<tr><td colspan="2">' . nl2br(html($article_content["acontent_comment"])) . '</td></tr>';
            }
            $info .= '</table>';

            if($cut_article_content == $article_content["acontent_id"] ) {
                $a .= '<li class="cp-row bg-row-pink" id="acontent_' . $article_content["acontent_id"] . '" data-id="' . $article_content["acontent_id"] . '" data-sort="' . $article_content["acontent_sorting"] . '" data-type="articlecontent" style="--depth:' . ((int) $counter + 1) . '">' . LF;
            } elseif($copy_article_content == $article_content["acontent_id"]) {
                $a .= '<li class="cp-row bg-row-pink" id="acontent_' . $article_content["acontent_id"] . '" data-id="' . $article_content["acontent_id"] . '" data-sort="' . $article_content["acontent_sorting"] . '" data-type="articlecontent" style="--depth:' . ((int) $counter + 1) . '">' . LF;
            } else {
                $a .= '<li class="cp-row hover-amber border-bottom-light bg-row-white" id="acontent_' . $article_content["acontent_id"] . '" data-id="' . $article_content["acontent_id"] . '" data-sort="' . $article_content["acontent_sorting"] . '" data-type="articlecontent" style="--depth:' . ((int) $counter + 1) . '">' . LF;
            }

            $cntpart_type = $GLOBALS['wcs_content_type'][$article_content['acontent_type']];
            if (!empty($article_content['acontent_module'])) {
                if ($article_content['acontent_type'] == 30 && isset($GLOBALS['BL']['modules'][$article_content['acontent_module']]['listing_title'])) {
                    $cntpart_type .= ': ' . $GLOBALS['BL']['modules'][$article_content['acontent_module']]['listing_title'];
                } elseif ($article_content['acontent_type'] == 60 && function_exists('get_custom_contentpart_title')) {
                    $cntpart_type .= ': ' . get_custom_contentpart_title($article_content['acontent_module']);
                }
            }

            $block = empty($article_content['acontent_block']) ? 'CONTENT' : $article_content['acontent_block'];
            switch ($block) {
                case 'CONTENT':
                    $block_class = 'cp-block-content';
                    break;
                case 'LEFT':
                    $block_class = 'cp-block-left';
                    break;
                case 'RIGHT':
                    $block_class = 'cp-block-right';
                    break;
                case 'HEADER':
                    $block_class = 'cp-block-header';
                    break;
                case 'FOOTER':
                    $block_class = 'cp-block-footer';
                    break;
                case 'CPSET':
                    $block_class = 'cp-block-cpset';
                    break;
                case 'SYSTEM':
                    $block_class = 'cp-block-system';
                    break;
                default:
                    $block_class = 'cp-block-default';
                    break;
            }

            $a .= '<div class="struct-row-label text-nowrap"><i class="fa-solid fa-list-alt fa-fw me-1" aria-hidden="true" data-bs-toggle="tooltip" data-bs-html="true" title="' . html($info, true) . '"></i>';
            $a .= '<span class="badge ' . $block_class . ' fw-normal badge-align me-1">{' . html($block) . '}</span>';
            $a .= '<span class="badge bg-secondary fw-normal badge-align me-1">' . html($cntpart_type) . '</span>';
            if (!empty($article_content['acontent_title'])) {
                $a .= html($article_content['acontent_title']);
            }
            $a .= '</div>';
            $a .= '<div class="struct-row-actions text-nowrap text-end">';
            $at = ' ' . html($cntpart_type) . (!empty($article_content['acontent_title']) ? ': ' . html($article_content['acontent_title']) : '') . ' {' . html($block) . '} ';

            if($cut_article_content) {
                if($cut_article_content != $article_content["acontent_id"]) {
                    $a .= '<a class="btn btn-sm btn-warning me-1" href="include/inc_act/act_structure.php?do='.rawurlencode('7|'.$cut_article_content."|".$article_content["acontent_aid"]."|".$article_content["acontent_sorting"]);
                    $a .= '" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_content_paste'];
                    $a .= " [".$at."]\"><i class=\"fa-solid fa-arrow-down\" aria-hidden=\"true\"></i></a>";
                } else {
                    $a .= "<a class=\"btn btn-sm btn-danger me-1\" href=\"phpwcms.php?do=articles\" title=\"";
                    $a .= $GLOBALS['BL']['be_func_content_paste_cancel']." [".$at."]";
                    $a .= "\"><i class=\"fa-solid fa-times fa-fw\"></i></a>";
                }
            }
            if($copy_article_content) {
                if($copy_article_content != $article_content["acontent_id"]) {
                    $a .= '<a class="btn btn-sm btn-warning me-1" href="include/inc_act/act_structure.php?do='.rawurlencode('8|'.$copy_article_content.'|'.$article_content["acontent_aid"].'|'.$article_content["acontent_sorting"]);
                    $a .= '" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_content_paste'];
                    $a .= " [".$at."]\"><i class=\"fa-solid fa-arrow-down\" aria-hidden=\"true\"></i></a>";
                } else {
                    $a .= "<a class=\"btn btn-sm btn-danger me-1\" href=\"phpwcms.php?do=articles\" title=\"";
                    $a .= $GLOBALS['BL']['be_func_content_paste_cancel']." [".$at."]";
                    $a .= "\"><i class=\"fa-solid fa-times fa-fw\"></i></a>";
                }
            }

            $a .= '<div class="btn-group btn-group-sm btn-group-outer" role="group" aria-label="group'.$article_content["acontent_id"].'">';
            //edit content part; the whole list renders only for writable articles
            $a .= '<a class="btn btn-sm btn-blue" role="button" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_content_edit'].' ['.$at.']" href="phpwcms.php?do=articles&amp;p=2&amp;s=1&amp;aktion=2&amp;id='.$article[$akey]["article_id"].'&amp;acid='.$article_content["acontent_id"].'"><i class="fa-solid fa-pencil-alt fa-fw"></i></a>';
            $a .= '<div class="btn-group btn-group-sm" role="group">';
            $a .= '<a class="btn btn-sm btn-blue darken dropdown-toggle" role="button" href="#" id="dropdownAcontentLink'.$article_content["acontent_id"].'" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">'.$GLOBALS['BL']['be_func_struct_more_action'].'</a>';

            $a .= '<div class="dropdown-menu" aria-labelledby="dropdownAcontentLink'.$article_content["acontent_id"].'">';
            $a .= '<h6 class="dropdown-header">'.$at.'</h6>';
            if(has_admin_permission('artstruc')) {
                //copy content part
                $a .= '<a class="dropdown-item" href="phpwcms.php?do=articles&amp;accopy='.$article_content["acontent_id"].'"><i class="fa-solid fa-copy fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_content_copy'].'</a>';
                //cut content part
                $a .= '<a class="dropdown-item" href="phpwcms.php?do=articles&amp;accut='.$article_content["acontent_id"].'"><i class="fa-solid fa-cut fa-fw disabled" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_content_cut'].'</a>';
            }
            $a .= '<a class="dropdown-item" href="include/inc_act/act_articlecontent.php?do=9,'.$article_content["acontent_aid"].','.$article_content["acontent_id"].'"';
            $a .= ' data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_article_cnt_delpart'].'"';
            $a .= ' data-confirm-type="danger" data-confirm-action="'.html($GLOBALS['BL']['be_article_cnt_delpart']).'" data-confirm="'.html($GLOBALS['BL']['be_article_cnt_delpart']." \n[".$article_content['acontent_title']."] ?").'"';
            $a .= '><i class="fa-regular fa-trash-alt fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_article_cnt_delpart'].'</a>';
            $a .= '</div></div>';
            $a .= '<button id="abtnarticlecontent'.$article_content["acontent_id"].'" class="btn fa btn-sm visible '.($article_content["acontent_visible"]==0 ? "btn-danger" : "btn-success").'" data-id="'.$article_content["acontent_id"].'" data-type="articlecontent" data-table="articlecontent" data-field="acontent_visible" data-fieldid="acontent_id" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_fprivfunc_cactivefile'].'"><i class="fa-solid '.($article_content["acontent_visible"]==0 ? "fa-eye-slash" : "fa-eye").' fa-fw" aria-hidden="true"></i></button>';

            $a .= '</div></li>' . LF;
        }

        if($a) {
            echo '<ul class="cp-list" data-aid="' . (int) $article[$akey]["article_id"] . '">' . LF;
            echo $a;
            echo '</ul>' . LF;
        }
    }
}

function listmode_edits($listmode, $struct, $key, $an, $copy_article_content, $cut_article_content, $copy_article, $copy_id, $cut_article, $cut_id, $forbid_cut, $forbid_copy, $count_row, $child_sort) {

    // $an is the raw category name: escape it for the HTML output here
    $an = html($an);

    // Decide which action available
    $a = '';
    switch($listmode) {

    case 0:     //cut article
                if($cut_article) {
                    $a .= '<a class="btn btn-sm btn-warning me-1" href="include/inc_act/act_structure.php?do=3'.'%7C'.$cut_article.'%7C';
                    $a .= $struct[$key]["acat_id"].'" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_struct_paste_article']." \n[".$an;
                    $a .= "]\"><i class=\"fa-solid fa-arrow-down\" aria-hidden=\"true\"></i></a>";
                }
                //copy article
                if($copy_article && has_admin_permission('artstruc')) {
                    $a .= '<a class="btn btn-sm btn-warning me-1" href="include/inc_act/act_structure.php?do=5'.'%7C'.$copy_article.'%7C';
                    $a .= $struct[$key]["acat_id"].'" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_struct_paste_article']." \n[".$an;
                    $a .= "]\"><i class=\"fa-solid fa-arrow-down\" aria-hidden=\"true\"></i></a>";
                }
                //cut structure
                if($cut_id) {
                    if($cut_id != $struct[$key]["acat_id"] && !$forbid_cut) {
                        $a .= '<a class="btn btn-sm btn-warning me-1" href="include/inc_act/act_structure.php?do=1'.'%7C'.$cut_id.'%7C'.$struct[$key]["acat_id"].'%7C';
                        $a .= $child_sort.'" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_struct_paste_level'];
                        $a .= " [".$an."]\"><i class=\"fa-solid fa-arrow-down\" aria-hidden=\"true\"></i></a>";
                    } elseif($cut_id == !$forbid_cut) {
                        $a .= "<a class=\"btn btn-sm btn-danger me-1\" href=\"phpwcms.php?do=articles\" title=\"";
                        $a .= $GLOBALS['BL']['be_func_content_paste_cancel']; //." [".$at."]";
                        $a .= "\"><i class=\"fa-solid fa-times fa-fw\"></i></a>";
                    }
                }
                //copy structure
                if($copy_id) {
                    if($copy_id != $struct[$key]["acat_id"] && !$forbid_copy) {
                        $a .= '<a class="btn btn-sm btn-warning me-1" href="include/inc_act/act_structure.php?do=6'.'%7C'.$copy_id.'%7C'.$struct[$key]["acat_id"].'%7C';
                        $a .= $child_sort.'" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_struct_paste_level'];
                        $a .= " [".$an."]\"><i class=\"fa-solid fa-arrow-down\" aria-hidden=\"true\"></i></a>";
                    } elseif($copy_id == !$forbid_copy) {
                        $a .= "<a class=\"btn btn-sm btn-danger me-1\" href=\"phpwcms.php?do=articles\" title=\"";
                        $a .= $GLOBALS['BL']['be_func_content_paste_cancel']; //." [".$at."]";
                        $a .= "\"><i class=\"fa-solid fa-times fa-fw\"></i></a>";
                    }
                }

                //Sortierungslink
                $sort_up        = (($count_row>1 && $key)?1:0);
                $sort_down      = (($count_row>1 && $key+1<$count_row)?1:0);

                $a .= '<div class="btn-group btn-group-sm btn-group-outer" role="group" aria-label="group'.$struct[$key]["acat_id"].'">';

                $a .= '<a class="btn btn-sm btn-blue" role="button" title="'.$GLOBALS['BL']['be_func_struct_sedit'].' ['.$an.']" data-bs-toggle="tooltip" href="phpwcms.php?do=articles&amp;p=6&amp;struct=';
                if($struct[$key]["acat_id"]) {
                    $a .= $struct[$key]["acat_struct"]."&amp;cat=".$struct[$key]["acat_id"];
                } else {
                    $a .= 'index';
                }
                $a .= '"><i class="fa-solid fa-pencil-alt fa-fw"></i></a>';

                $a .= '<div class="btn-group btn-group-sm" role="group">';
                $a .= '<a class="btn btn-sm btn-blue darken dropdown-toggle" role="button" href="#" id="dropdownStrucLink'.$struct[$key]["acat_id"].'" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">'.$GLOBALS['BL']['be_func_struct_more_action'].'</a>';

                $a .= '<div class="dropdown-menu" aria-labelledby="dropdownStrucLink'.$struct[$key]["acat_id"].'">';
                $a .= '<h6 class="dropdown-header">'.$an.'</h6>';
                $a .= '<a class="dropdown-item" href="phpwcms.php?do=articles&amp;p=6&amp;struct='.$struct[$key]["acat_id"].'&amp;sort='.$child_sort.'" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_struct_insert_level'].' ['.$an.']"><i class="fa-solid fa-plus fa-fw" aria-hidden="true"></i> <i class="fa-solid fa-folder fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_insert_level_short'].'</a>';
                 $a .= '<a class="dropdown-item" href="phpwcms.php?do=articles&amp;p=1&amp;struct='.$struct[$key]["acat_id"].'" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_struct_new_article'].'"><i class="fa-solid fa-plus fa-fw" aria-hidden="true"></i> <i class="fa-solid fa-file fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_new_article_short'].'</a>';
                //copy structur
                if($struct[$key]["acat_id"]) {
                  $a .= '<a class="dropdown-item" href="phpwcms.php?do=articles&amp;cop='.$struct[$key]["acat_id"].'"><i class="fa-solid fa-copy fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_copy_level'].'</a>';
                }
                //cut structur
                if($struct[$key]["acat_id"]) {
                  $a .= '<a class="dropdown-item" href="phpwcms.php?do=articles&amp;cut='.$struct[$key]["acat_id"].'"><i class="fa-solid fa-cut disabled fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_cut_level'].'</a>';
                }
                //sort structur up
                if($sort_up) {
                  $a .= '<a class="dropdown-item" href="include/inc_act/act_structure.php?do=2'.'%7C'.$struct[$key]["acat_id"].'%7C'.($key*10).'%7C'.$struct[$key-1]["acat_id"].
                '%7C'.(($key+1)*10).'"><i class="fa-solid fa-caret-up fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_sort_up'].'</a>';
                }
                //sort structur down
                if($sort_down) {
                  $a .= '<a class="dropdown-item" href="include/inc_act/act_structure.php?do=2'.'%7C'.$struct[$key]["acat_id"].'%7C'.(($key+2)*10).'%7C'.$struct[$key+1]["acat_id"].
                '%7C'.(($key+1)*10).'"><i class="fa-solid fa-caret-down fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_sort_down'].'</a>';
                }
                //delete structur
                if($struct[$key]["acat_id"]) {
                  $a .= '<a class="dropdown-item" href="include/inc_act/act_structure.php?do=9%7C'.$struct[$key]["acat_id"].'"';
                  $a .= ' data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_func_struct_del_struct'].'"';
                  $a .= ' data-confirm-type="danger" data-confirm-action="'.html($GLOBALS['BL']['be_func_struct_del_struct']).'" data-confirm="'.html($GLOBALS['BL']['be_func_struct_del_struct']." \n[".$struct[$key]['acat_name']."] ?").'"';
                  $a .= '><i class="fa-regular fa-trash-alt fa-fw" aria-hidden="true"></i> '.$GLOBALS['BL']['be_func_struct_del_struct'].'</a>';
                }

                $a .= '</div></div>'.LF;

                $a .= '<button id="abtnstruct'.$struct[$key]["acat_id"].'" class="btn fa btn-sm visible '.($struct[$key]["acat_aktiv"]==0 ? "btn-warning" : "btn-success").'" data-id="'.$struct[$key]["acat_id"].'" data-type="struct" data-table="articlecat" data-field="acat_aktiv" data-fieldid="acat_id" data-bs-toggle="tooltip" title="'.$GLOBALS['BL']['be_fprivfunc_cactivefile'].'"><i class="fa-solid '.($struct[$key]["acat_aktiv"]==0 ? "fa-eye-slash" : "fa-eye").' fa-fw" aria-hidden="true"></i></button>';

                $a .= '</div>'.LF;
                break;

        default: $a .= "&nbsp;";

    }
    return $a;
}

function update_404redirect() {

    $data = array(
        'error' => array(),
        'data'  => array(
            'rid'       => intval($_POST['rid'] ?? ''),
            'alias'     => clean_slweg($_POST['alias'] ?? ''),
            'id'        => trim($_POST['id'] ?? '') === '' ? '' : intval($_POST['id'] ?? ''),
            'aid'       => trim($_POST['aid'] ?? '') === '' || !intval($_POST['aid'] ?? '') ? '' : intval($_POST['aid'] ?? ''),
            'type'      => empty($_POST['type']) || !in_array($_POST['type'] ?? '', array('alias', 'id', 'aid', 'link')) ? '' : clean_slweg($_POST['type'] ?? ''),
            'active'    => empty($_POST['active']) ? 0 : 1,
            'shortcut'  => empty($_POST['shortcut']) ? 0 : 1,
            'code'      => empty($_POST['code']) || !in_array($_POST['code'] ?? '', array('301', '307', '404', '401', '503')) ? '' : clean_slweg($_POST['code'] ?? ''),
            'target'    => clean_slweg($_POST['target'] ?? ''),
            'changed'   => date('Y-m-d H:i:s')
        )
    );

    if(!$data['data']['aid'] && !$data['data']['alias'] && $data['data']['id'] == '' && !isset($_POST['delete_'.md5((string) $data['data']['rid'])])) {
        $data['error'][] = $GLOBALS['BL']['be_redirect_error1'];
    }
    if($data['data']['type'] && $data['data']['target'] === '') {
        $data['error'][] = $GLOBALS['BL']['be_redirect_error2'];
    } elseif(($data['data']['type'] == 'id' || $data['data']['type'] == 'aid') && !is_intval($data['data']['target'])) {
        $data['error'][] = $GLOBALS['BL']['be_redirect_error3'];
    }

    if(count($data['error'])) {
        $data['data']['active'] = 0;
        set_status_message(implode('<br />', $data['error']), 'error');
    } else {
        $data['error'] = NULL;
        $rid = $data['data']['rid'];
        unset($data['data']['rid']);
        if($rid) {
            // Mark for deletion
            if(isset($_POST['delete_'.md5((string) $rid)])) {
                $data['data']['active'] = 9;
                $result = _dbQuery('DELETE FROM '.DB_PREPEND.'redirect WHERE rid='.$rid, 'DELETE');
            } else {
                $result = _dbUpdate('redirect', $data['data'], 'rid='.$rid);
            }
        } else {
            $result = _dbInsert('redirect', $data['data']);
            if(isset($result['INSERT_ID'])) {
                $rid = $result['INSERT_ID'];
            }
        }
        $data['data']['rid'] = $rid;

        if($result) {
            if($data['data']['active'] == 9) {
                set_status_message(str_replace('{ID}', $data['data']['rid'], $GLOBALS['BL']['be_action_deleted']), 'success');
                headerRedirect('phpwcms.php?'.get_token_get_string().'&do=admin&p=14');
            } else {
                set_status_message($GLOBALS['BL']['be_successfully_saved'], 'success');
            }
        } else {
            set_status_message($GLOBALS['BL']['be_error_while_save'], 'error');
        }
    }

    return $data;

}
