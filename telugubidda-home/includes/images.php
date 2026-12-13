<?php
/**
 * Downsized copies of images in the uploads folder, for grids and thumbnails.
 *
 * The old site's photos are ~2500px and ~0.5MB each; a grid of 58 of them is 26MB.
 * tb_img() returns the URL of a copy at most $w pixels wide, made once with the
 * server's image editor and kept in uploads/tb-thumbs/. Making copies is capped at
 * ~3 seconds per page view; anything not ready yet is served at full size, and that
 * page is marked not-to-cache so the next visit finishes the job instead of a stale
 * page being cached for days.
 */

if (!defined('ABSPATH')) {
    exit;
}

function tb_img($url, $w) {
    static $deadline = null;
    if (!is_string($url) || $url === '') {
        return $url;
    }
    $up = wp_get_upload_dir();
    if (!empty($up['error'])) {
        return $url;
    }
    // Only files inside the uploads folder (absolute or root-relative URL).
    $path    = (string) wp_parse_url($url, PHP_URL_PATH);
    $up_path = rtrim((string) wp_parse_url($up['baseurl'], PHP_URL_PATH), '/');
    if ($up_path === '' || strpos($path, $up_path . '/') !== 0) {
        return $url;
    }
    $rel  = rawurldecode(substr($path, strlen($up_path) + 1));
    $real = realpath($up['basedir'] . '/' . $rel);
    $base = realpath($up['basedir']);
    if (!$real || !$base || strpos($real, $base . DIRECTORY_SEPARATOR) !== 0 || strpos($rel, 'tb-thumbs/') === 0) {
        return $url;
    }
    $ext = strtolower(pathinfo($real, PATHINFO_EXTENSION));
    if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp'), true)) {
        return $url;
    }
    $name = md5($rel . '|' . @filemtime($real)) . '-' . (int) $w . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    $file = $up['basedir'] . '/tb-thumbs/' . $name;
    $out  = $up['baseurl'] . '/tb-thumbs/' . $name;
    if (file_exists($file)) {
        return $out;
    }
    $size = @getimagesize($real);
    if ($size && $size[0] <= $w * 1.15) {
        return $url; // already small enough
    }
    if ($deadline === null) {
        $deadline = microtime(true) + 3.0;
    }
    if (microtime(true) > $deadline) {
        tb_img_pending();
        return $url;
    }
    if (!wp_mkdir_p($up['basedir'] . '/tb-thumbs')) {
        return $url;
    }
    $ed = wp_get_image_editor($real);
    if (is_wp_error($ed)) {
        return $url;
    }
    $ed->resize($w, null, false);
    $ed->set_quality($w <= 800 ? 76 : 82);
    $saved = $ed->save($file);
    if (is_wp_error($saved) || empty($saved['path'])) {
        return $url;
    }
    if ($saved['path'] !== $file) {
        @rename($saved['path'], $file); // the editor may have changed the extension
    }
    return file_exists($file) ? $out : $url;
}

/** Keep this page out of the page cache: some copies are still being made. */
function tb_img_pending() {
    if (!defined('DONOTCACHEPAGE')) {
        define('DONOTCACHEPAGE', true);
    }
    do_action('litespeed_control_set_nocache', 'telugubidda: image copies still being made');
}

/** Swap full-size uploaded images inside post content for a copy at most $w wide. */
function tb_img_content($html, $w = 1600) {
    return preg_replace_callback('#(<img\b[^>]*?\ssrc=)(["\'])([^"\']+)\2#i', function ($m) use ($w) {
        return $m[1] . $m[2] . esc_url(tb_img(html_entity_decode($m[3]), $w)) . $m[2];
    }, $html);
}
