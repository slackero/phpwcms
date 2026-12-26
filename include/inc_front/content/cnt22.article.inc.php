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

// RSS feed

if( !empty($crow["acontent_form"]) && is_string($crow["acontent_form"]) ) {
	$rssfeed = unserialize($crow["acontent_form"], ['allowed_classes' => false]);
} elseif( empty($rssfeed) || !is_array($rssfeed) ) {
	$rssfeed = array();
}

// Feed
if( isset($rssfeed['rssurl']) && !empty($rssfeed['rssurl']) ) {

	$rss_tmpl_path = !empty($rssfeed['template']) ? phpwcms_template_set_cntpart_file('rssfeed', $rssfeed['template']) : '';
	if( $rss_tmpl_path === '' ) {
		$set_fallback_rssfeed = phpwcms_template_set_file('rssfeed.tmpl');
		$rssfeed['template'] = $set_fallback_rssfeed !== '' ? render_device( @file_get_contents($set_fallback_rssfeed) ) : '';
	} else {
		$rssfeed['template'] = render_device( @file_get_contents($rss_tmpl_path) );
	}
	if(!$rssfeed['template']) {

		$rssfeed['template'] = '<!--ITEM_START//--><li><a href="{LINK}" target="_blank">{TITLE}</a></li><!--ITEM_END//-->
<!--DIVIDER_START//--><hr /><!--DIVIDER_END//-->
<!--FEEDINFO_START//--><p>{IMAGE}</p><!--FEEDINFO_END//-->
<!--RSSFEED_START//-->[ATTR_CLASS]<div class="{ATTR_CLASS}"[ATTR_ID] id="{ATTR_ID}"[/ATTR_ID]>[/ATTR_CLASS][ATTR_CLASS_ELSE][ATTR_ID]<div id="{ATTR_ID}">[/ATTR_ID][/ATTR_CLASS_ELSE][TITLE]<h3>{TITLE}</h3>[/TITLE][SUBTITLE]<h4>{SUBTITLE}</h4>[/SUBTITLE]<div class="rss-feed">{FEEDINFO}<ul>{ITEMS}</ul></div>[ATTR_CLASS]</div>[/ATTR_CLASS][ATTR_CLASS_ELSE][ATTR_ID]</div>[/ATTR_ID][/ATTR_CLASS_ELSE]<!--RSSFEED_END//-->';

	}

	// Get Template
	$rss['template_ITEM']		= get_tmpl_section('ITEM',		$rssfeed['template']);
	$rss['template_DIVIDER']	= get_tmpl_section('DIVIDER',	$rssfeed['template']);
	$rss['template_FEEDINFO']	= get_tmpl_section('FEEDINFO',	$rssfeed['template']);
	$rss['template_RSSFEED']	= get_tmpl_section('RSSFEED',	$rssfeed['template']);

	$rss_obj = new \SimplePie\SimplePie();

	// Output Encoding Charset
	$rss_obj->set_output_encoding( PHPWCMS_CHARSET );

	// Input Encoding Charset
	if(!empty($rssfeed['content_type'])) {
		$rss_obj->set_input_encoding( $rssfeed['content_type'] );
	}

	// Feed Cache Timeout
	if(!$rssfeed["timeout"]) {
		// set to default value = 3600 seconds = 1 hour
		$rssfeed["timeout"] = 3600;
	}
	if($rssfeed["cacheoff"]) {
		// check if cache enabled or not
		$rssfeed["timeout"] = 0;
	}

	// Fetch RSS XML via SSRF-safe HTTP client (with optional file cache in PHPWCMS_RSS)
	$rss_raw_xml = false;
	$rss_cache_file = '';
	if($rssfeed["timeout"] && defined('PHPWCMS_RSS') && is_dir(PHPWCMS_RSS) && is_writable(PHPWCMS_RSS)) {
		$rss_cache_file = PHPWCMS_RSS . 'cp22_' . hash('sha256', (string)$rssfeed['rssurl']) . '.xml';
		if(is_file($rss_cache_file) && (time() - (int)filemtime($rss_cache_file)) < (int)$rssfeed["timeout"]) {
			$rss_raw_xml = @file_get_contents($rss_cache_file);
		}
	}
	if(!is_string($rss_raw_xml) || $rss_raw_xml === '') {
		$rss_raw_xml = phpwcms_safe_http_get((string)$rssfeed['rssurl'], array(
			'timeout'   => 15,
			'max_bytes' => 5 * 1024 * 1024,
		));
		if(is_string($rss_raw_xml) && $rss_raw_xml !== '' && $rss_cache_file !== '') {
			@file_put_contents($rss_cache_file, $rss_raw_xml);
		}
	}

	$rss_obj->enable_cache( false );

	// Remove surrounding DIV
	$rss_obj->remove_div( true );

	// Strip all HTML Tags
	$rss_obj->strip_htmltags();

	// Limit items
	if($rssfeed["item"]) {
		$rss_obj->set_item_limit( $rssfeed["item"] );
	}

	// Init Feed only when SSRF-safe fetch succeeded
	if(is_string($rss_raw_xml) && $rss_raw_xml !== '') {
		$rss_obj->set_raw_data( $rss_raw_xml );
		$rss_obj->init();
	}

	if( $rss_obj->data ) {

		$safe_rss_url = static function (?string $url): string {
			$url = trim((string)$url);
			if ($url === '') {
				return '';
			}
			$scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
			return in_array($scheme, ['http', 'https'], true) ? html_specialchars($url) : '';
		};

		// check RSS image
		$rss_image_url = $safe_rss_url($rss_obj->get_image_url());
		if( $rss_image_url !== '' ) {
			$rss_image_link = $safe_rss_url($rss_obj->get_image_link() ?: $rss_obj->get_permalink());
			$rss_image_tag = '<img src="' . $rss_image_url . '" alt="' . html_specialchars((string)$rss_obj->get_image_title()) . '"' . PHPWCMS_LAZY_LOADING . HTML_TAG_CLOSE;
			$rss['temp_feedinfo'] = $rss_image_link !== ''
				? '<a href="' . $rss_image_link . '" target="_blank" rel="noopener noreferrer">' . $rss_image_tag . '</a>'
				: $rss_image_tag;

			$rss['template_FEEDINFO'] = render_cnt_template($rss['template_FEEDINFO'], 'IMAGE', $rss['temp_feedinfo']);

		} else {
			$rss['template_FEEDINFO'] = render_cnt_template($rss['template_FEEDINFO'], 'IMAGE', '');
		}

		$rss['template_FEEDINFO'] = render_cnt_template($rss['template_FEEDINFO'], 'TITLE', html_specialchars((string)$rss_obj->get_title()));
		$rss['template_FEEDINFO'] = render_cnt_template($rss['template_FEEDINFO'], 'DESCRIPTION', phpwcms_purify_html((string)$rss_obj->get_description()));

		$c				= 0;
		$rss['items']	= array();

		foreach($rss_obj->get_items() as $rssvalue) {

			// general item info
			$rss['items'][$c] = render_cnt_template($rss['template_ITEM'], 'LINK', $safe_rss_url($rssvalue->get_permalink()) );
			$rss['items'][$c] = render_cnt_template($rss['items'][$c], 'TITLE', html_specialchars((string)$rssvalue->get_title()) );
			$rss['items'][$c] = render_cnt_template($rss['items'][$c], 'DESCRIPTION', phpwcms_purify_html((string)$rssvalue->get_description()) );
			$rss['items'][$c] = render_cnt_template($rss['items'][$c], 'CONTENT', phpwcms_purify_html((string)$rssvalue->get_content()) );

			// author
			$rss['item_author'] = $rssvalue->get_author();
			$rss['items'][$c] = render_cnt_template($rss['items'][$c], 'AUTHOR', $rss['item_author'] ? html_specialchars((string)$rss['item_author']->get_name()) : '' );

			// item date
			$rss['items'][$c] = render_cnt_date($rss['items'][$c], $rssvalue->get_date('U') );

			// Thumbnail
			$rss['item_thumbnail'] = '';
			if($rss['enclosure'] = $rssvalue->get_enclosure()) {

				$thumb_candidate = (string)$rss['enclosure']->get_thumbnail();
				if(!$thumb_candidate && $rss['enclosure']->get_link()) {
					$thumb_candidate = (string)$rss['enclosure']->get_link();
					$thumb_path = (string)parse_url($thumb_candidate, PHP_URL_PATH);
					if($thumb_path !== '' && ($rss['item_thumbnail_ext'] = which_ext($thumb_path))) {
						if(!in_array(strtolower($rss['item_thumbnail_ext']), array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
							$thumb_candidate = '';
						}
					} else {
						$thumb_candidate = '';
					}
				}
				$rss['item_thumbnail'] = $safe_rss_url($thumb_candidate);
			}
			$rss['items'][$c] = render_cnt_template($rss['items'][$c], 'IMAGE', $rss['item_thumbnail']);

			$c++;

			if($rssfeed["item"] && $rssfeed["item"] == $c) {

				break;

			}
		}

		// whole rss feed
		$rss['template_RSSFEED'] = render_cnt_template($rss['template_RSSFEED'], 'ATTR_CLASS', html($crow['acontent_attr_class']));
        $rss['template_RSSFEED'] = render_cnt_template($rss['template_RSSFEED'], 'ATTR_ID', html($crow['acontent_attr_id']));
		$rss['template_RSSFEED'] = render_cnt_template($rss['template_RSSFEED'], 'TITLE', html_specialchars($crow['acontent_title']) );
		$rss['template_RSSFEED'] = render_cnt_template($rss['template_RSSFEED'], 'SUBTITLE', html_specialchars($crow['acontent_subtitle']) );
		$rss['template_RSSFEED'] = render_cnt_template($rss['template_RSSFEED'], 'ITEMS', implode( LF , $rss['items'] ) );
		$rss['template_RSSFEED'] = str_replace('{FEEDINFO}', $rss['template_FEEDINFO'], $rss['template_RSSFEED']);
		$rss['template_RSSFEED'] = render_cnt_template($rss['template_RSSFEED'], 'LINK', $safe_rss_url($rss_obj->get_permalink()) );
		$rss['template_RSSFEED'] = str_replace('{DIVIDER}', $rss['template_DIVIDER'], $rss['template_RSSFEED']);

		$CNT_TMP .= $rss['template_RSSFEED'];

	}

}
unset($rss, $rssfeed);
