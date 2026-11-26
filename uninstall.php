<?php
/**
 * Remove plugin-owned data only.
 *
 * @package DalaFormsForFluentForms
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

$vfcff2317_active_ids = get_option('vfcff2317_active_forms', array());
$vfcff2317_design_ids = get_option('vfcff2317_customized_forms', array());
$vfcff2317_form_ids = array_unique(array_merge(
    is_array($vfcff2317_active_ids) ? $vfcff2317_active_ids : array(),
    is_array($vfcff2317_design_ids) ? $vfcff2317_design_ids : array()
));
foreach ($vfcff2317_form_ids as $vfcff2317_form_id) {
    delete_option('vfcff2317_form_' . absint($vfcff2317_form_id));
    delete_option('vfcff2317_published_' . absint($vfcff2317_form_id));
}
delete_option('vfcff2317_active_forms');
delete_option('vfcff2317_customized_forms');
delete_option('vfcff2317_storage_version');
delete_option('vfcff2317_css_file_available');
delete_option('vfcff2317_css_revision');
delete_option('vfcff2317_css_generator_version');

$vfcff2317_uploads = wp_upload_dir();
if (empty($vfcff2317_uploads['error'])) {
    $vfcff2317_directory = trailingslashit($vfcff2317_uploads['basedir']) . 'vfcff2317-styles';
    $vfcff2317_file = trailingslashit($vfcff2317_directory) . 'frontend.css';
    if (is_file($vfcff2317_file)) {
        wp_delete_file($vfcff2317_file);
    }
    // Remove only our own empty directory; never delete other uploads.
    if (is_dir($vfcff2317_directory)) {
        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if (WP_Filesystem()) {
            global $wp_filesystem;
            if ($wp_filesystem && is_object($wp_filesystem)) {
                // Non-recursive: the directory is left intact if other files exist.
                $wp_filesystem->rmdir($vfcff2317_directory, false);
            }
        }
    }
}
