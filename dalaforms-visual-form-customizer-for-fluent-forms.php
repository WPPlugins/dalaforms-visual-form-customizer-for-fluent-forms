<?php
/**
 * Plugin Name: DalaForms – Visual Form Customizer for Fluent Forms
 * Description: Customize the visual design of Fluent Forms with a live preview and ready-made styles. A third-party extension, not affiliated with Fluent Forms.
 * Version: 1.0.0
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Requires Plugins: fluentform
 * Author: davelabs
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dalaforms-visual-form-customizer-for-fluent-forms
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('VFCFF2317_VERSION', '1.0.0');
define('VFCFF2317_PATH', plugin_dir_path(__FILE__));
define('VFCFF2317_URL', plugin_dir_url(__FILE__));

require_once VFCFF2317_PATH . 'includes/class-vfcff2317-styles.php';
require_once VFCFF2317_PATH . 'includes/class-vfcff2317-designs.php';
require_once VFCFF2317_PATH . 'includes/class-vfcff2317-plugin.php';

add_action('plugins_loaded', array('VFCFF2317_Plugin', 'init'), 30);
