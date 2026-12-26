<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

if (!defined('PHPWCMS_SETUP')) {
    die("You Cannot Access This Script Directly, Have a Nice Day.");
}

require_once __DIR__ . '/setup.template_presets.inc.php';
$template_preset_sets = setup_template_preset_sets($DOCROOT, (string)($phpwcms['templates'] ?? 'template'));
$template_preset_session = $_SESSION['setup_template_presets'] ?? null;
$template_preset_selection = setup_template_preset_selection($template_preset_sets, is_array($template_preset_session) ? $template_preset_session : null);

?>
<h2 class="h4 text-primary fw-normal mb-3">7. Content &amp; Media Defaults</h2>

<form action="setup.php?step=5" method="post">
    <input type="hidden" name="setup_csrf_token" value="<?php echo html_specialchars($_SESSION['setup_csrf_token'] ?? ''); ?>" />
    <div class="card mb-4 border">
        <div class="card-header bg-light fw-bold">Content &amp; Image Dimension Limits</div>
        <div class="card-body">

            <div class="form-group row">
                <label for="file_maxsize" class="col-sm-3 col-form-label fw-bold">Max File Upload Size</label>
                <div class="col-sm-6">
                    <div class="input-group">
                        <input name="file_maxsize" type="number" min="0" step="1024" class="form-control" id="file_maxsize" value="<?php echo (int)$phpwcms['file_maxsize'] ?>" />
                        
                            <span class="input-group-text">Bytes</span>
                        
                    </div>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">52428800 = 50 MB</div>
            </div>

            <div class="form-group row">
                <label for="content_width" class="col-sm-3 col-form-label fw-bold">Content Column Width</label>
                <div class="col-sm-6">
                    <div class="input-group">
                        <input name="content_width" type="number" min="100" class="form-control" id="content_width" value="<?php echo (int)$phpwcms['content_width'] ?>" />
                        
                            <span class="input-group-text">px</span>
                        
                    </div>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Base width (Default: 538)</div>
            </div>

            <div class="form-group row">
                <label for="img_list_width" class="col-sm-3 col-form-label fw-bold">Thumbnail Dimensions</label>
                <div class="col-sm-6">
                    <div class="input-group">
                        <input name="img_list_width" type="number" min="10" class="form-control" id="img_list_width" value="<?php echo (int)$phpwcms['img_list_width'] ?>" placeholder="Width" />
                        
                            <span class="input-group-text">&times;</span>
                        
                        <input name="img_list_height" type="number" min="10" class="form-control" id="img_list_height" value="<?php echo (int)$phpwcms['img_list_height'] ?>" placeholder="Height" />
                        
                            <span class="input-group-text">px</span>
                        
                    </div>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Default: 100 &times; 75</div>
            </div>

            <div class="form-group row">
                <label for="img_prev_width" class="col-sm-3 col-form-label fw-bold">Preview Dimensions</label>
                <div class="col-sm-6">
                    <div class="input-group">
                        <input name="img_prev_width" type="number" min="10" class="form-control" id="img_prev_width" value="<?php echo (int)$phpwcms['img_prev_width'] ?>" placeholder="Width" />
                        
                            <span class="input-group-text">&times;</span>
                        
                        <input name="img_prev_height" type="number" min="10" class="form-control" id="img_prev_height" value="<?php echo (int)$phpwcms['img_prev_height'] ?>" placeholder="Height" />
                        
                            <span class="input-group-text">px</span>
                        
                    </div>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Default: 538 &times; 400</div>
            </div>

            <div class="form-group row mb-0">
                <label for="max_time" class="col-sm-3 col-form-label fw-bold">Session Timeout</label>
                <div class="col-sm-6">
                    <div class="input-group">
                        <input name="max_time" type="number" min="60" class="form-control" id="max_time" value="<?php echo (int)$phpwcms['max_time'] ?>" />
                        
                            <span class="input-group-text">seconds</span>
                        
                    </div>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Default: 1800 (30 min)</div>
            </div>

        </div>
    </div>

<?php
$img_tools = detect_system_image_tools();

// Recommended priority: Imagick > ImageMagick CLI > GraphicsMagick CLI > GD
$recommended_engine = 'GD2';
if ($img_tools['imagick']['installed']) {
    $recommended_engine = 'IMAGICK';
} elseif ($img_tools['imagemagick']['installed']) {
    $recommended_engine = 'IMAGEMAGICK';
} elseif ($img_tools['graphicsmagick']['installed']) {
    $recommended_engine = 'GRAPHICSMAGICK';
} elseif ($img_tools['gd']['installed']) {
    $recommended_engine = 'GD2';
}

$current_img_lib = !empty($phpwcms['image_library']) ? strtoupper($phpwcms['image_library']) : $recommended_engine;
$suggested_path = $phpwcms['library_path'] ?? '';
if (empty($suggested_path)) {
    if (!empty($img_tools['imagemagick']['path'])) {
        $suggested_path = dirname($img_tools['imagemagick']['path']);
    } elseif (!empty($img_tools['graphicsmagick']['path'])) {
        $suggested_path = dirname($img_tools['graphicsmagick']['path']);
    } elseif (!empty($img_tools['netpbm']['path'])) {
        $suggested_path = $img_tools['netpbm']['path'];
    }
}
?>
    <?php if ($template_preset_sets !== []): ?>
    <div class="card mb-4 border">
        <div class="card-header bg-light fw-bold">Template Sets &amp; Page Layouts</div>
        <div class="card-body">
            <p class="form-text text-muted small mt-0 mb-3">Choose the shipped template sets and page layouts to install. Each set provides a full width, left sidebar and right sidebar layout template; the first selected layout becomes the default template.</p>
            <?php foreach ($template_preset_sets as $template_preset_slug => $template_preset_set): ?>
                <fieldset class="mb-3">
                    <legend class="fs-6 fw-bold mb-1"><?php echo html_specialchars($template_preset_set['label']); ?></legend>
                    <?php if ($template_preset_set['description'] !== ''): ?>
                        <div class="form-text text-muted small mb-2"><?php echo html_specialchars($template_preset_set['description']); ?></div>
                    <?php endif; ?>
                    <div class="d-flex flex-wrap gap-3">
                        <?php foreach ($template_preset_set['layouts'] as $template_preset_key => $template_preset_layout): ?>
                            <?php
                            $template_preset_value = $template_preset_slug . ':' . $template_preset_key;
                            $template_preset_id = 'install_preset_' . preg_replace('/[^a-z0-9_-]/i', '_', $template_preset_value);
                            ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="install_presets[]" value="<?php echo html_specialchars($template_preset_value); ?>" id="<?php echo html_specialchars($template_preset_id); ?>"<?php echo in_array($template_preset_value, $template_preset_selection, true) ? ' checked="checked"' : ''; ?> />
                                <label class="form-check-label" for="<?php echo html_specialchars($template_preset_id); ?>"><?php echo html_specialchars($template_preset_layout['name']); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="card mb-4 border">
        <div class="card-header bg-light fw-bold">PDF Export (Optional)</div>
        <div class="card-body">

            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="install_mpdf" id="install_mpdf" value="1"<?php echo !empty($phpwcms['enable_pdf']) ? ' checked="checked"' : ''; ?> />
                <label class="form-check-label fw-bold" for="install_mpdf">Install mPDF addon and enable frontend PDF export</label>
            </div>
            <div class="form-text text-muted small mt-2">Downloads <code>phpwcms-mpdf-addon.zip</code> from the phpwcms GitHub release matching this version and extracts it into <code>include/vendor-mpdf/</code>, then sets <code>enable_pdf = 1</code>. Requires the PHP <code>zip</code> extension and HTTPS access to github.com. If the download fails, setup continues with PDF export disabled; install the addon manually and set <code>enable_pdf = 1</code> later.</div>

        </div>
    </div>

    <div class="card mb-4 border">
        <div class="card-header bg-light fw-bold">Image Processing &amp; Graphics Library</div>
        <div class="card-body">

            <div class="form-group row">
                <label for="image_library" class="col-sm-3 col-form-label fw-bold">Graphics Engine</label>
                <div class="col-sm-6">
                    <select name="image_library" class="form-select" id="image_library">
                        <option value="Imagick"<?php echo ($current_img_lib === 'IMAGICK') ? ' selected="selected"' : '' ?>>Imagick &ndash; PHP Extension (PECL) <?php echo $img_tools['imagick']['installed'] ? ($recommended_engine === 'IMAGICK' ? '&bull; Recommended' : '&bull; Installed') : '' ?></option>
                        <option value="ImageMagick"<?php echo ($current_img_lib === 'IMAGEMAGICK') ? ' selected="selected"' : '' ?>>ImageMagick CLI &ndash; convert / magick <?php echo $img_tools['imagemagick']['installed'] ? ($recommended_engine === 'IMAGEMAGICK' ? '&bull; Recommended' : '&bull; Available') : '' ?></option>
                        <option value="GraphicsMagick"<?php echo ($current_img_lib === 'GRAPHICSMAGICK' || $current_img_lib === 'GM') ? ' selected="selected"' : '' ?>>GraphicsMagick CLI &ndash; gm <?php echo $img_tools['graphicsmagick']['installed'] ? ($recommended_engine === 'GRAPHICSMAGICK' ? '&bull; Recommended' : '&bull; Available') : '' ?></option>
                        <option value="GD2"<?php echo ($current_img_lib === 'GD2' || empty($current_img_lib)) ? ' selected="selected"' : '' ?>>GD2 &ndash; PHP GD Library 2.x <?php echo $img_tools['gd']['installed'] ? ($recommended_engine === 'GD2' ? '&bull; Recommended / Default' : '&bull; Installed') : '' ?></option>
                        <option value="NetPBM"<?php echo ($current_img_lib === 'NETPBM') ? ' selected="selected"' : '' ?>>NetPBM CLI Tools <?php echo $img_tools['netpbm']['installed'] ? '&bull; Available' : '' ?></option>
                    </select>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Priority: Imagick &gt; ImageMagick &gt; GraphicsMagick &gt; GD2</div>
            </div>

            <div class="form-group row">
                <label for="library_path" class="col-sm-3 col-form-label fw-bold">CLI Library Path</label>
                <div class="col-sm-6">
                    <input name="library_path" type="text" class="form-control" id="library_path" value="<?php echo html_specialchars($suggested_path) ?>" placeholder="/usr/local/bin" />
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Path to binary directory (only for ImageMagick, GM or NetPBM)</div>
            </div>

            <div class="form-group row">
                <label for="jpg_quality" class="col-sm-3 col-form-label fw-bold">JPEG Quality</label>
                <div class="col-sm-6">
                    <div class="input-group">
                        <input name="jpg_quality" type="number" min="10" max="100" class="form-control" id="jpg_quality" value="<?php echo isset($phpwcms['jpg_quality']) ? (int)$phpwcms['jpg_quality'] : 85 ?>" />
                        
                            <span class="input-group-text">%</span>
                        
                    </div>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Range 25&ndash;100 (Default: 85)</div>
            </div>

            <div class="form-group row">
                <label for="webp_quality" class="col-sm-3 col-form-label fw-bold">WebP Quality</label>
                <div class="col-sm-6">
                    <div class="input-group">
                        <input name="webp_quality" type="number" min="10" max="100" class="form-control" id="webp_quality" value="<?php echo isset($phpwcms['webp_quality']) ? (int)$phpwcms['webp_quality'] : 85 ?>" />
                        
                            <span class="input-group-text">%</span>
                        
                    </div>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Range 25&ndash;100 (Default: 85)</div>
            </div>

            <div class="form-group row mb-0">
                <label for="sharpen_level" class="col-sm-3 col-form-label fw-bold">Sharpen Level</label>
                <div class="col-sm-6">
                    <select name="sharpen_level" class="form-select" id="sharpen_level">
                        <option value="0"<?php echo (empty($phpwcms['sharpen_level'])) ? ' selected="selected"' : '' ?>>0 &ndash; No sharpening</option>
                        <option value="1"<?php echo (!isset($phpwcms['sharpen_level']) || (int)$phpwcms['sharpen_level'] === 1) ? ' selected="selected"' : '' ?>>1 &ndash; Subtle (Default)</option>
                        <option value="2"<?php echo ((int)($phpwcms['sharpen_level'] ?? 0) === 2) ? ' selected="selected"' : '' ?>>2 &ndash; Medium</option>
                        <option value="3"<?php echo ((int)($phpwcms['sharpen_level'] ?? 0) === 3) ? ' selected="selected"' : '' ?>>3 &ndash; High</option>
                        <option value="4"<?php echo ((int)($phpwcms['sharpen_level'] ?? 0) === 4) ? ' selected="selected"' : '' ?>>4 &ndash; Very High</option>
                        <option value="5"<?php echo ((int)($phpwcms['sharpen_level'] ?? 0) === 5) ? ' selected="selected"' : '' ?>>5 &ndash; Extra Sharp</option>
                    </select>
                </div>
                <div class="col-sm-3 form-text text-muted small align-self-center">Applies to ImageMagick &amp; GraphicsMagick</div>
            </div>

        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
        <a href="setup.php?step=4" class="btn btn-secondary">&larr; Previous Step</a>
        <button type="submit" class="btn btn-primary">Save &amp; Continue &rarr;</button>
    </div>
    <input name="do" type="hidden" value="1" />
</form>
