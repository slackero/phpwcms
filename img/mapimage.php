<?php
/**
 * phpwcms
 *
 * @author Oliver Georgi <og@phpwcms.org>
 * @copyright Copyright (c) 2002-2026, Oliver Georgi
 * @license http://opensource.org/licenses/GPL-2.0 GNU GPL-2
 *
 **/

$phpwcms = array();
require_once( '../include/config/conf.inc.php' );
require_once( '../include/inc_lib/default.inc.php' );

$img_dir = realpath(PHPWCMS_TEMPLATE . 'inc_cntpart/map/map_img');
$img_file_raw = isset($_GET['i']) ? basename(str_replace('\\', '/', rawurldecode($_GET['i']))) : '';
$img_file_path = ($img_dir !== false && $img_file_raw !== '' && $img_file_raw !== '.' && $img_file_raw !== '..')
    ? realpath($img_dir . DIRECTORY_SEPARATOR . $img_file_raw)
    : false;
if ($img_file_path === false || $img_dir === false || !str_starts_with($img_file_path, $img_dir . DIRECTORY_SEPARATOR) || !is_file($img_file_path)) {
    $img_file_path = '';
}
$img_quality = 87;
$img_info = $img_file_path !== '' ? @getimagesize($img_file_path) : false;
$img_val = ( isset( $_GET['v'] ) ) ? explode( ',', $_GET['v'] ) : array( 1, 7, 7, 'FFFFFF', 'FF4000' );
$img_val[0] = max(0, min(64, (int)($img_val[0] ?? 1))); // border in px
$img_val[1] = max(1, min(256, (int)($img_val[1] ?? 7))); // width in px
$img_val[2] = max(1, min(256, (int)($img_val[2] ?? 7))); // height in px
$img_val[3] = empty( $img_val[3] ) ? hex2rgb( 'FFFFFF' ) : hex2rgb( $img_val[3] ); // background color array RGB
$img_val[4] = empty( $img_val[4] ) ? hex2rgb( 'FF4000' ) : hex2rgb( $img_val[4] ); // fill color array RGB
$img_val[5] = round( $img_val[1] / 2 ); // position -x
$img_val[6] = round( $img_val[2] / 2 ); // position -y
$img_val[7] = max(0, $img_val[1] - ( 2 * $img_val[0] )); // width inner fill
$img_val[8] = max(0, $img_val[2] - ( 2 * $img_val[0] )); // height inner fill
$do = 0;

if ( $img_info ) {
    $img_file = $img_file_path;

    switch ( $img_info[2] ) {
        case IMAGETYPE_GIF: // GIF
            if ( function_exists( 'imagegif' ) ) {
                $img_mimetype = 'image/gif';
                $img_target = 'gif';
            } else {
                $img_mimetype = 'image/png';
                $img_target = 'png';
            }
            $img_source = imagecreatefromgif( $img_file );
            $do = 1;
            break;

        case IMAGETYPE_JPEG: // JPG
            $img_mimetype = 'image/jpeg';
            $img_target = 'jpg';
            $img_source = imagecreatefromjpeg( $img_file );
            $do = 1;
            break;

        case IMAGETYPE_PNG: // PNG
            $img_mimetype = 'image/png';
            $img_target = 'png';
            $img_source = imagecreatefrompng( $img_file );
            $do = 1;
            break;

        case IMAGETYPE_WEBP: // WEBP
            $img_mimetype = 'image/webp';
            $img_target = 'webp';
            $img_source = imagecreatefromwebp( $img_file );
            $do = 1;
            break;

        case IMAGETYPE_AVIF: // AVIF
            $img_mimetype = 'image/avif';
            $img_target = 'avif';
            $img_source = function_exists( 'imagecreatefromavif' ) ? imagecreatefromavif( $img_file ) : false;
            $do = 1;
            break;
    }

    // fill image with points
    $img_point = imagecreate( $img_val[1], $img_val[2] );
    $background_color = imagecolorallocate( $img_point, $img_val[3]['r'], $img_val[3]['g'], $img_val[3]['b'] );
    $fill_color = imagecolorallocate( $img_point, $img_val[4]['r'], $img_val[4]['g'], $img_val[4]['b'] );
    imagefilledrectangle( $img_point, $img_val[0], $img_val[0], $img_val[7], $img_val[8], $fill_color );

    if ( isset( $_GET['xy'] ) ) {
        $points = explode( ',', trim( $_GET['xy'] ) );
        if ( count( $points ) ) {
            foreach ( $points as $value ) {
                $point = explode( 'x', $value );
                imagecopymerge( $img_source, $img_point, (int) ((int) $point[0] - $img_val[5]), (int) ((int) $point[1] - $img_val[6]), 0, 0, $img_val[1], $img_val[2], 100 );
            }
        }
    }
    unset( $img_point );
}

if ( $do && !empty($img_source) ) {
    header( 'Content-type: ' . $img_mimetype );
    header( 'X-Content-Type-Options: nosniff' );

    switch ( $img_target ) {
        case 'jpg':
            imagejpeg( $img_source, null, $img_quality );
            break;
        case 'webp':
            imagewebp( $img_source, null, $img_quality );
            break;
        case 'avif':
            if ( function_exists( 'imageavif' ) ) {
                imageavif( $img_source, null, $img_quality );
            }
            break;
        case 'png':
            imagepng( $img_source, null, 9 );
            break;
        case 'gif':
            imagegif( $img_source );
            break;
    }

    unset( $img_source );
} else {
    // error / no image
    header( 'Content-type: image/png' );
    $new_img = imagecreatetruecolor( 75, 20 );
    $text_color = imagecolorallocate( $new_img, 255, 255, 255 );
    imagestring( $new_img, 1, 5, 5, "Image Error", $text_color );
    imagepng( $new_img, null, 9 );
    unset( $new_img );
}

function hex2rgb( $hex ) {
    $color = trim( str_replace( '#', '', $hex ) );

    return array(
        'r' => intval( hexdec( substr( $color, 0, 2 ) ) ),
        'g' => intval( hexdec( substr( $color, 2, 2 ) ) ),
        'b' => intval( hexdec( substr( $color, 4, 2 ) ) ),
    );
}
