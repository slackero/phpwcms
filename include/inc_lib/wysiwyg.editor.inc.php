<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

// wysiwyg editor



if(!isset($wysiwyg_editor['editor'])) {
	$wysiwyg_editor['editor'] = 1;
	if(isset($_SESSION["WYSIWYG_EDITOR"])) {
		$wysiwyg_editor['editor'] = $_SESSION["WYSIWYG_EDITOR"];
	}
}

if(!isset($wysiwyg_editor['value'])) {
	$wysiwyg_editor['value'] = '';
}
if(empty($wysiwyg_editor['field'])) {
	$wysiwyg_editor['field'] = 'wysiwyg_editor';
}
if(empty($wysiwyg_editor['height'])) {
	$wysiwyg_editor['height'] = '400px';
}
if(empty($wysiwyg_editor['width'])) {
	$wysiwyg_editor['width'] = '100%';
}
if(empty($wysiwyg_editor['rows'])) {
	$wysiwyg_editor['rows'] = '15';
}

$wysiwyg_editor['id'] = wysiwyg_editor_field_id($wysiwyg_editor['field']);

// optional class and verbatim attributes, e.g. from custom field definitions.
// A given class replaces the functional editor class; attributes are inserted
// as configured and must never come from request or database input.
$wysiwyg_editor['class']       = isset($wysiwyg_editor['class']) && is_string($wysiwyg_editor['class']) ? trim($wysiwyg_editor['class']) : '';
$wysiwyg_editor['attributes']  = isset($wysiwyg_editor['attributes']) && is_string($wysiwyg_editor['attributes']) ? trim($wysiwyg_editor['attributes']) : '';
$wysiwyg_editor['attr_suffix'] = $wysiwyg_editor['attributes'] !== '' ? ' ' . $wysiwyg_editor['attributes'] : '';

if($wysiwyg_editor['editor']) {

	$wysiwyg_editor['lang']	= isset($_SESSION["wcs_user_lang"]) ? $_SESSION["wcs_user_lang"] : 'en';
	$wysiwyg_editor['is_tab'] = !empty($wysiwyg_editor['config']) && $wysiwyg_editor['config'] === 'tabs';

	if ($wysiwyg_editor['editor'] == 2) {
		$BE['HEADER']['tinymce.js'] = getJavaScriptSourceLink('include/vendor/tinymce/tinymce/tinymce.min.js');

		// simple textarea - no WYSIWYG editor
		echo '<textarea class="'.html($wysiwyg_editor['class'] !== '' ? $wysiwyg_editor['class'] : 'tinymce-editor').'" name="'.$wysiwyg_editor['field'].'" rows="'.$wysiwyg_editor['rows'].'" id="'.$wysiwyg_editor['id'].'"'.$wysiwyg_editor['attr_suffix'].'>';
		echo html($wysiwyg_editor['value'], true).'</textarea>';

		echo '<script type="text/javascript">' . LF;
		echo '(function() {' . LF;
		echo '	var cfg = {' . LF;
		echo '	license_key: "gpl",' . LF;
		echo '	selector: "#' . $wysiwyg_editor['id'] . '",' . LF;
		echo '	width: "' . $wysiwyg_editor['width'] . '",' . LF;
		echo '	height: "' . $wysiwyg_editor['height'] . '",' . LF;
		echo '	plugins: "advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table help wordcount",' . LF;
		echo '	menubar: false,' . LF;
		echo '	toolbar: "undo redo | blocks | bold italic underline forecolor backcolor | link image media table | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | removeformat | fontfamily fontsize | code fullscreen",' . LF;
		echo '	skin: (document.documentElement.getAttribute("data-bs-theme") === "dark" ? "oxide-dark" : "oxide"),' . LF;
		echo '	content_css: (document.documentElement.getAttribute("data-bs-theme") === "dark" ? "dark" : "default"),' . LF;
		$tinymce_lang = $wysiwyg_editor['lang'];
		$tinymce_lang_file = 'include/vendor/mklkj/tinymce-i18n/langs/' . $tinymce_lang . '.js';
		if ($tinymce_lang !== 'en' && is_file(PHPWCMS_ROOT . '/' . $tinymce_lang_file)) {
			echo '	language: "' . $tinymce_lang . '",' . LF;
			echo '	language_url: "' . $tinymce_lang_file . '",' . LF;
		} else {
			echo '	language: "en",' . LF;
		}
		echo '	convert_urls: false,' . LF;
		if (!empty($phpwcms['FCK_FileBrowser'])) {
			echo '	file_picker_callback: function (callback, value, meta) {' . LF;
			echo '		window.activeTinyMceCallback = callback;' . LF;
			echo '		let url = "filebrowser.php?opt=17";' . LF;
			echo '		if (meta.filetype === "file" || meta.filetype === "link") {' . LF;
			echo '			url = "articlebrowser.php?opt=16";' . LF;
			echo '		}' . LF;
			echo '		window.open(url, "FileBrowser", "width=800,height=600,resizable=yes,scrollbars=yes");' . LF;
			echo '	},' . LF;
		}
		echo '	branding: false,' . LF;
		echo '	promotion: false' . LF;
		echo '	};' . LF;
		echo '	window.phpwcmsTinymceConfigs = window.phpwcmsTinymceConfigs || [];' . LF;
		echo '	window.phpwcmsTinymceConfigs.push(cfg);' . LF;
		echo '	tinymce.init(cfg);' . LF;
		echo '})();' . LF;
		echo '</script>';
	} else {
		$BE['HEADER']['ckeditor.js'] = getJavaScriptSourceLink('include/inc_ext/ckeditor/ckeditor.js');

		// simple textarea - no WYSIWYG editor
		echo '<textarea class="'.html($wysiwyg_editor['class'] !== '' ? $wysiwyg_editor['class'] : 'ckeditor').'" name="'.$wysiwyg_editor['field'].'" rows="'.$wysiwyg_editor['rows'].'" id="'.$wysiwyg_editor['id'].'"'.$wysiwyg_editor['attr_suffix'].'>';
		echo html($wysiwyg_editor['value'], true).'</textarea>';

		echo '<script type="text/javascript">' . LF;
		echo 'if(!CKEDITOR.instances["'.$wysiwyg_editor['id'].'"]) {' . LF;
		echo '	CKEDITOR.replace("'.$wysiwyg_editor['id'].'", {';

		if($wysiwyg_editor['is_tab'] && is_file(PHPWCMS_TEMPLATE.'config/ckeditor/ckeditor.config-tabs.js')) {

			echo '
			customConfig: "' . PHPWCMS_URL . TEMPLATE_PATH . 'config/ckeditor/ckeditor.config-tabs.js"';

		} elseif(is_file(PHPWCMS_TEMPLATE.'config/ckeditor/ckeditor.config.js')) {

			echo '
			customConfig: "'.PHPWCMS_URL.TEMPLATE_PATH.'config/ckeditor/ckeditor.config.js"';

		} else {

			echo "
			toolbar: [
				{name: 'tools', items: ['Maximize', '-', 'Source', '-', 'Undo', 'Redo', '-', 'Paste', 'PasteText', 'PasteFromWord', '-', 'Find', '-', 'ShowBlocks']},
				{name: 'links', items: ['Link', 'Unlink', 'Anchor']},
				{name: 'colors', items: ['TextColor', 'BGColor']},
				{name: 'basicstyles', groups: ['basicstyles', 'cleanup'], items: ['Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-', 'RemoveFormat']},
				{name: 'paragraph', groups: ['align', 'list', 'indent', 'blocks'], items: ['JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BulletedList', 'NumberedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', 'CreateDiv']},
				{name: 'insert', items: ['Image', 'Table', 'HorizontalRule', 'Iframe', 'SpecialChar']},
				{name: 'styles', items: ['Styles', 'Format', 'Font']},
				{name: 'about', items: ['About']}
			],
			width: '" . $wysiwyg_editor['width'] . "',
			height: '" . $wysiwyg_editor['height'] . "',
			extraPlugins: 'magicline,image2',
			removePlugins: 'image,flash',
			toolbarCanCollapse: true,
			toolbarStartupExpanded: " . ($wysiwyg_editor['is_tab'] ? 'false' : 'true') . ",
			forcePasteAsPlainText: true,
			pasteFromWordRemoveFontStyles: true,
			pasteFromWordRemoveStyles: true,
			pasteFromWordPromptCleanup: true,
			language: '".$wysiwyg_editor['lang']."'";
		}

		if (!empty($phpwcms['FCK_FileBrowser'])) {
			echo ',' . LF;
			// adding article browser
			echo '		filebrowserBrowseUrl: "'.PHPWCMS_URL.'articlebrowser.php?opt=16",' . LF;
			echo '		filebrowserImageBrowseUrl : "'.PHPWCMS_URL.'filebrowser.php?opt=17",' . LF;
			echo '		filebrowserWindowWidth: "640",' . LF;
			echo '		filebrowserWindowHeight: "480"';
		}
		echo LF . '	});' . LF;
		echo '};' . LF;
		echo '</script>';
	}

} else {

	// simple textarea - no WYSIWYG editor
	echo '<textarea name="'.$wysiwyg_editor['field'].'" rows="'.$wysiwyg_editor['rows'];
	echo '" class="'.html($wysiwyg_editor['class'] !== '' ? $wysiwyg_editor['class'] : 'v12 editor-textarea').'" id="'.$wysiwyg_editor['id'].'" ';
	echo 'style="width:'.$wysiwyg_editor['width'].';height:'.$wysiwyg_editor['height'].';"'.$wysiwyg_editor['attr_suffix'].'>';
	echo html($wysiwyg_editor['value'], true).'</textarea>';

}
