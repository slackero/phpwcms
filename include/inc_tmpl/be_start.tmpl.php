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


// set backend listing values
$_phpwcms_home['homeMaxArticles'] = empty($_COOKIE['homeMaxArticles']) ? 10 : (int)$_COOKIE['homeMaxArticles'];
$_phpwcms_home['homeMaxCntParts'] = empty($_COOKIE['homeMaxCntParts']) ? 10 : (int)$_COOKIE['homeMaxCntParts'];
$_phpwcms_home['homeCntType'] = empty($_COOKIE['homeCntType']) ? '' : $_COOKIE['homeCntType'];

if(isset($_POST['homeMaxArticles'])) {
	if($_phpwcms_home['homeMaxArticles'] = (int)$_POST['homeMaxArticles']) {
		@setcookie('homeMaxArticles', (string)$_phpwcms_home['homeMaxArticles'], time()+31536000, '/', getCookieDomain(), PHPWCMS_SSL, true); // store cookie for 1 year
    }
}
if(isset($_POST['homeMaxCntParts'])) {
	if($_phpwcms_home['homeMaxCntParts'] = (int)$_POST['homeMaxCntParts']) {
		@setcookie('homeMaxCntParts', (string)$_phpwcms_home['homeMaxCntParts'], time()+31536000, '/', getCookieDomain(), PHPWCMS_SSL, true); // store cookie for 1 year
    }
    $_phpwcms_home['homeCntType'] = clean_slweg($_POST['homeCntType']);
	@setcookie('homeCntType', $_phpwcms_home['homeCntType'], time()+31536000, '/', getCookieDomain(), PHPWCMS_SSL, true); // store cookie for 1 year
    $_SESSION['phpwcms_backend_search'] = '';
}

// set if user has admin rights
$_usql = $_SESSION["wcs_user_admin"] ? '' : 'AND article_uid='. (int)$_SESSION["wcs_user_id"] .' ';

// first list last edited articles
$_asql_1  = "SELECT *, DATE_FORMAT(acontent_tstamp, '".$BL['be_sqlshortdatetime']."') AS acontent_changed FROM ".DB_PREPEND."articlecontent t1 ";
$_asql_1 .= "LEFT JOIN ".DB_PREPEND."article t2 ON ";
$_asql_1 .= "t1.acontent_aid = t2.article_id ";
$_asql_1 .= 'WHERE t1.acontent_trash=0 AND t2.article_deleted=0 ';
$_asql_1 .= $_usql;
if(is_intval($_phpwcms_home['homeCntType'])) {
    $_asql_1 .= ' AND t1.acontent_type=' . _dbEscape($_phpwcms_home['homeCntType']);
}
if(!empty($_SESSION['phpwcms_backend_search'])) {
    $search_escaped = _dbEscapeLike($_SESSION['phpwcms_backend_search']);
    $_asql_1 .= ' AND (';
    $_asql_1 .= ' CONCAT(t1.acontent_title,t1.acontent_subtitle,t1.acontent_text,t1.acontent_html) LIKE ' . $search_escaped;
    $_asql_1 .= ' OR ';
    $_asql_1 .= ' CONCAT(t2.article_title,t2.article_subtitle,t2.article_summary) LIKE ' . $search_escaped;
    $_asql_1 .= ' ) ';

    $_be_search = $BL['be_ctype_search'] . ': ' . html($_SESSION['phpwcms_backend_search']);
} else {
    $_be_search = $BL['be_last_edited'];
}
$_asql_1 .= ' ORDER BY acontent_tstamp DESC LIMIT ' . $_phpwcms_home['homeMaxCntParts'];
$_last10_articlecontent = _dbQuery($_asql_1);

$_asql_1  = "SELECT article_id, article_cid, article_title, article_subtitle, article_aktiv, article_uid, article_lang, ";
$_asql_1 .= "date_format(article_tstamp, '" . $BL['be_sqlshortdatetime'] . "') AS article_date ";
$_asql_1 .= 'FROM ' . DB_PREPEND . 'article WHERE article_deleted=0 ';
$_asql_1 .= $_usql;
if (!empty($_SESSION['phpwcms_backend_search'])) {
    $_asql_1 .= ' AND CONCAT(article_title,article_subtitle,article_summary) LIKE ' . _dbEscapeLike($_SESSION['phpwcms_backend_search']) . ' ';
}
$_asql_1 .= 'ORDER BY article_tstamp DESC LIMIT '.$_phpwcms_home['homeMaxArticles'];
$_last10_article = _dbQuery($_asql_1);

?>

<h1 class="visually-hidden"><?php echo html($BL['be_page_title'] ?? 'Dashboard'); ?></h1>
<div class="dashboard card mb-4">
<div class="card-header">
	<div class="row align-items-center">
		<div class="col">
			<h2><?php echo $BL['be_cnt_articles'] .' <span class="smalltext">('. $_be_search . ')</span>' ?></h2>
		</div>
		<div class="col-sm-auto text-end">
			<form class="formRightInput" action="phpwcms.php?<?php echo get_token_get_string(); ?>" id="setHomeMaxArticles" name="setHomeMaxArticles" method="post">
				<select class="form-select form-select-sm" name="homeMaxArticles" onchange="this.form.submit();">
					<?php foreach (array(5,10,15,25,50,75,100,150) as $x): ?>
					<option value="<?php echo $x ?>"<?php is_selected($_phpwcms_home['homeMaxArticles'], $x) ?>><?php echo $x ?></option>
					<?php endforeach; ?>
					<option value="99999"<?php is_selected(99999, $_phpwcms_home['homeMaxArticles']) ?>><?php echo $BL['be_ftptakeover_all'] ?></option>
				</select>
			</form>
		</div>
	</div>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-sm table-valign-middle mb-0">
  <thead class="bg-body-tertiary">
  <tr class="bg-grey">
    <th class="text-start home-title"><?php echo $BL['be_article_atitle'] ?></th>
    <th class="text-nowrap home-date"><?php echo $BL['be_cnt_last_edited'] ?></th>
    <th class="home-actions">&nbsp;</th>
  </tr>
  </thead>
  <tbody>
<?php
  if (count($_last10_article)) {
      $row_count = 0;
      foreach ($_last10_article as $value) {
          echo '<tr>';
          echo '  <td class="home-article">'.html($value['article_title']);
          if ($value['article_subtitle']) {
              echo ' / ' . html($value['article_subtitle']);
          }
          echo '</td>';
          echo '  <td class="text-nowrap home-date">&nbsp;'.$value['article_date'].'&nbsp;</td>';
          echo '  <td class="text-end text-nowrap home-actions">';
          if(count($phpwcms['allowed_lang'])) {
              echo '<span class="me-3 fi fi-' . ($lang = strtolower(empty($value["article_lang"]) ? $phpwcms['default_lang'] : $value["article_lang"])) . '" title="' . get_language_name($lang) . '"></span>';
          }
          echo '<div class="btn-group btn-group-sm" role="group" aria-label="home-article-'.$value['article_id'].'">';
          echo '<button id="abtnarticle'.$value['article_id'].'" class="btn fa btn-sm visible '.($value['article_aktiv'] == 0 ? 'btn-warning' : 'btn-success').'" data-id="'.$value['article_id'].'" data-type="article" data-table="article" data-field="article_aktiv" data-fieldid="article_id" data-bs-toggle="tooltip" title="'.html($BL['be_tooltip_visibility']).'"><i class="fa-solid '.($value['article_aktiv'] == 0 ? 'fa-eye-slash' : 'fa-eye').' fa-fw" aria-hidden="true"></i></button>';
          echo '<a class="btn btn-sm btn-blue" role="button" title="'.html($BL['be_func_struct_edit']).'" data-bs-toggle="tooltip" href="phpwcms.php?do=articles&amp;p=2&amp;s=1&amp;id='.$value['article_id'].'"><i class="fa-solid fa-pencil-alt"></i></a>';
          echo '</div>';
          echo '</td>';
          echo '</tr>';
          $row_count++;
      }
  }
?>
  </tbody>
</table>
</div>
    <div class="mt-3">
      <a href="phpwcms.php?<?php echo get_token_get_string(); ?>&amp;do=articles" class="btn btn-sm btn-blue"><i class="fa-solid fa-list me-1"></i> <?php echo $BL['be_subnav_article_center'] ?></a>
      <a href="phpwcms.php?<?php echo get_token_get_string(); ?>&amp;do=articles&amp;p=1&amp;struct=0" class="btn btn-sm btn-blue ms-1"><i class="fa-solid fa-plus me-1"></i> <?php echo $BL['be_subnav_article_new'] ?></a>
    </div>
  </div>
</div>

<div class="dashboard card mb-4">
<div class="card-header">
	<div class="row align-items-center">
		<div class="col">
  			<h2><?php echo $BL['be_ctype'] .' <span class="smalltext">('. $_be_search .')</span>' ?></h2>
  		</div>
  		<div class="col-sm-auto text-end">
		<form class="formRightInput" action="phpwcms.php?<?php echo get_token_get_string(); ?>" id="setHomeMaxCntParts" name="setHomeMaxCntParts" method="post">
		<div class="d-flex gap-2 justify-content-end">
			<select class="form-select form-select-sm w-auto" name="homeCntType" onChange="this.form.submit();">
				<option value="">&#8211;</option>
				<?php foreach ($wcs_content_type as $key => $value): ?>
				<option value="<?php echo $key ?>"<?php is_selected($_phpwcms_home['homeCntType'], $key) ?>><?php echo $value ?></option>
				<?php endforeach; ?>
			</select>
			<select class="form-select form-select-sm w-auto" name="homeMaxCntParts" onchange="this.form.submit();">
				<?php foreach (array(5,10,15,25,50,75,100,150,200,250) as $x): ?>
				<option value="<?php echo $x ?>"<?php is_selected($_phpwcms_home['homeMaxCntParts'], $x) ?>><?php echo $x ?></option>
				<?php endforeach; ?>
				<option value="99999"<?php is_selected(99999, $_phpwcms_home['homeMaxCntParts']) ?>><?php echo $BL['be_ftptakeover_all'] ?></option>
			</select>
		</div>
		</form>
	</div>
</div>
</div>
<div class="card-body">
<div class="table-responsive">
<table class="table table-sm table-valign-middle mb-0">
  <thead class="bg-body-tertiary">
  <tr class="bg-grey">
    <th style="text-align:left" class="text-nowrap home-type"><?php echo $BL['be_cnt_type'] ?>&nbsp;</th>
    <th style="text-align:left" class="home-title"><?php echo $BL['be_article_atitle'].'/'.$BL['be_profile_label_notes'] ?></th>
    <th class="text-nowrap home-date"><?php echo $BL['be_cnt_last_edited'] ?>&nbsp;</th>
    <th class="home-actions">&nbsp;</th>
  </tr>
  </thead>
  <tbody>
<?php

  if (count($_last10_articlecontent)) {
      $row_count = 0;

      foreach ($_last10_articlecontent as $value) {
          if (($value["acontent_type"] == 30 && !isset($phpwcms['modules'][$value["acontent_module"] ])) || !isset($wcs_content_type[$value["acontent_type"]])) {
              continue;
          }

          echo '<tr>'.LF;

          echo '  <td class="home-type text-nowrap">'.$wcs_content_type[$value["acontent_type"]];
          if ($value["acontent_type"] == 30 && isset($BL['modules'][$value["acontent_module"]])) {
              echo ': '.$BL['modules'][$value["acontent_module"]]['listing_title'];
          } elseif ($value["acontent_type"] == 60 && function_exists('get_custom_contentpart_title')) {
              echo ': '.get_custom_contentpart_title($value["acontent_module"]);
          }
          echo '&nbsp;</td>'.LF;

          $value['notice'] = str_replace('###', ', ', trim($value['acontent_title'].'###'.$value['acontent_subtitle'].'###'.$value['acontent_comment'], '#'));
          if ($value['notice']) {
              $value['notice_long'] = $value['article_title'] . ' > ' . $value['notice'];
              $value['notice'] = getCleanSubString($value['article_title'], 15, '.') . ' > ' . $value['notice'];
          } else {
              $value['notice_long'] = $value['notice'] = $value['article_title'];
          }

          $value['notice'] = html(preg_replace('/\s+/', ' ', $value['notice']));

          echo '  <td class="home-cp" style="font-weight:normal">'.$value['notice'].'</td>'.LF;
          echo '  <td class="text-nowrap home-date">&nbsp;'.$value['acontent_changed'].'&nbsp;</td>'.LF;
          echo '  <td class="text-end text-nowrap home-actions">';
          echo '<div class="btn-group btn-group-sm" role="group" aria-label="home-cp-'.$value['acontent_id'].'">';
          echo '<button id="abtnacontent'.$value['acontent_id'].'" class="btn fa btn-sm visible '.($value['acontent_visible'] == 0 ? 'btn-warning' : 'btn-success').'" data-id="'.$value['acontent_id'].'" data-type="acontent" data-table="articlecontent" data-field="acontent_visible" data-fieldid="acontent_id" data-bs-toggle="tooltip" title="'.html($BL['be_tooltip_visibility']).'"><i class="fa-solid '.($value['acontent_visible'] == 0 ? 'fa-eye-slash' : 'fa-eye').' fa-fw" aria-hidden="true"></i></button>';
          echo '<a class="btn btn-sm btn-blue" title="'.html($BL['be_func_content_edit']).'" data-bs-toggle="tooltip" href="phpwcms.php?do=articles&amp;p=2&amp;s=1&amp;aktion=2&amp;id='.$value['acontent_aid'].'&amp;acid='.$value['acontent_id'].'"><i class="fa-solid fa-pencil-alt"></i></a>';
          echo '</div>';
          echo '</td>'.LF;
          echo '</tr>'.LF;
          $row_count++;
      }
  }

?>
  </tbody>
</table>
</div>
</div>
</div>
