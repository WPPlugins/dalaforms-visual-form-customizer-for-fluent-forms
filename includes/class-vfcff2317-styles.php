<?php
/**
 * Validated style settings and scoped CSS generation.
 *
 * @package DalaFormsForFluentForms
 */

if (!defined('ABSPATH')) {
    exit;
}

final class VFCFF2317_Styles
{
    // Internal CSS generator revision; the public plugin version remains 1.0.0.
    const GENERATOR_REVISION = 'submit-wrap-1';

    /**
     * Supported controls and their trusted CSS properties.
     * Values must never be concatenated into CSS before validation.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function schema()
    {
        return array(
            'container_bg'        => array('type' => 'color', 'default' => '#ffffff'),
            'container_border'    => array('type' => 'color', 'default' => '#e2e8f0'),
            'container_border_width' => array('type' => 'number', 'default' => 0, 'min' => 0, 'max' => 8),
            'container_radius'    => array('type' => 'number', 'default' => 12, 'min' => 0, 'max' => 48),
            'container_padding'   => array('type' => 'number', 'default' => 24, 'min' => 0, 'max' => 64),
            'field_bg'            => array('type' => 'color', 'default' => '#ffffff'),
            'field_border'        => array('type' => 'color', 'default' => '#cbd5e1'),
            'field_border_width'  => array('type' => 'number', 'default' => 1, 'min' => 0, 'max' => 6),
            'field_radius'        => array('type' => 'number', 'default' => 8, 'min' => 0, 'max' => 30),
            'field_min_height'    => array('type' => 'number', 'default' => 42, 'min' => 28, 'max' => 90),
            'field_text'          => array('type' => 'color', 'default' => '#1e293b'),
            'placeholder'         => array('type' => 'color', 'default' => '#64748b'),
            'label_color'         => array('type' => 'color', 'default' => '#334155'),
            'label_size'          => array('type' => 'number', 'default' => 14, 'min' => 10, 'max' => 26),
            'field_font_size'     => array('type' => 'number', 'default' => 15, 'min' => 12, 'max' => 28),
            'label_weight'        => array('type' => 'choice', 'default' => '600', 'values' => array('400', '500', '600', '700')),
            'required_color'      => array('type' => 'color', 'default' => '#dc2626'),
            'button_bg'           => array('type' => 'color', 'default' => '#2563eb'),
            'button_text'         => array('type' => 'color', 'default' => '#ffffff'),
            'button_radius'       => array('type' => 'number', 'default' => 8, 'min' => 0, 'max' => 30),
            'button_padding'      => array('type' => 'number', 'default' => 13, 'min' => 4, 'max' => 30),
            'button_hover'        => array('type' => 'color', 'default' => '#1d4ed8'),
            'button_align'        => array('type' => 'choice', 'default' => 'left', 'values' => array('left', 'center', 'right')),
            'field_gap'           => array('type' => 'number', 'default' => 18, 'min' => 0, 'max' => 64),
            'label_gap'           => array('type' => 'number', 'default' => 8, 'min' => 0, 'max' => 32),
            'button_gap'          => array('type' => 'number', 'default' => 8, 'min' => 0, 'max' => 48),
            'focus_color'         => array('type' => 'color', 'default' => '#2563eb'),
            'error_color'         => array('type' => 'color', 'default' => '#dc2626'),
            'success_color'       => array('type' => 'color', 'default' => '#15803d'),
        );
    }

    /**
     * @param mixed $raw_settings Untrusted input.
     * @return array<string, string|int>
     */
    public static function sanitize($raw_settings)
    {
        if (!is_array($raw_settings)) {
            return array();
        }

        $clean = array();
        foreach (self::schema() as $key => $definition) {
            if (!array_key_exists($key, $raw_settings)) {
                continue;
            }
            $value = $raw_settings[$key];
            if (!is_scalar($value)) {
                continue;
            }
            if ('color' === $definition['type']) {
                $value = strtolower(trim((string) $value));
                if (preg_match('/^#[0-9a-f]{6}$/', $value)) {
                    $clean[$key] = $value;
                }
            } elseif ('number' === $definition['type']) {
                if (is_numeric($value)) {
                    $clean[$key] = max($definition['min'], min($definition['max'], (int) $value));
                }
            } elseif ('choice' === $definition['type']) {
                $value = (string) $value;
                if (in_array($value, $definition['values'], true)) {
                    $clean[$key] = $value;
                }
            }
        }
        return $clean;
    }

    public static function option_key($form_id)
    {
        return 'vfcff2317_form_' . absint($form_id);
    }

    public static function saved($form_id)
    {
        return self::sanitize(get_option(self::option_key($form_id), array()));
    }

    /**
     * Declaration map is shared with the iframe via a safe JSON data attribute.
     * The preview edits a linked stylesheet through CSSOM; published rules are
     * built here with the exact same selector/property mapping.
     * Each declaration is [relative selector, CSS property, conversion].
     */
    public static function declaration_map()
    {
        return array(
            'container_bg' => array(array('', 'background-color', 'raw')),
            'container_border' => array(array('', 'border-color', 'raw')),
            'container_border_width' => array(array('', 'border-width', 'px'), array('', 'border-style', 'solid')),
            'container_radius' => array(array('', 'border-radius', 'px')),
            'container_padding' => array(array('', 'padding', 'px')),
            'field_bg' => array(array(' form .ff-el-form-control', 'background-color', 'raw')),
            'field_border' => array(array(' form .ff-el-form-control', 'border-color', 'raw')),
            'field_border_width' => array(array(' form .ff-el-form-control', 'border-width', 'px'), array(' form .ff-el-form-control', 'border-style', 'solid')),
            'field_radius' => array(array(' form .ff-el-form-control', 'border-radius', 'px')),
            'field_min_height' => array(array(' form .ff-el-form-control:not(textarea)', 'min-height', 'px')),
            'field_text' => array(array(' form .ff-el-form-control', 'color', 'raw')),
            'placeholder' => array(array(' form .ff-el-form-control::placeholder', 'color', 'raw')),
            'label_color' => array(array(' form .ff-el-input--label label', 'color', 'raw')),
            'label_size' => array(array(' form .ff-el-input--label label', 'font-size', 'px')),
            'field_font_size' => array(array(' form .ff-el-form-control', 'font-size', 'px')),
            'label_weight' => array(array(' form .ff-el-input--label label', 'font-weight', 'raw')),
            'required_color' => array(array(' form .ff-el-input--label .ff-el-required', 'color', 'raw')),
            'button_bg' => array(array(' form .ff-btn-submit', 'background-color', 'raw')),
            'button_text' => array(array(' form .ff-btn-submit', 'color', 'raw')),
            'button_radius' => array(array(' form .ff-btn-submit', 'border-radius', 'px')),
            'button_padding' => array(array(' form .ff-btn-submit', 'padding-top', 'px'), array(' form .ff-btn-submit', 'padding-bottom', 'px')),
            'button_hover' => array(array(' form .ff-btn-submit:hover', 'background-color', 'raw')),
            'button_align' => array(array(' form .ff_submit_btn_wrapper', 'text-align', 'raw'), array(' form .ff_submit_btn_wrapper', 'justify-content', 'flex-align')),
            'field_gap' => array(array(' form .ff-el-group', 'margin-bottom', 'px')),
            'label_gap' => array(array(' form .ff-el-input--label', 'margin-bottom', 'px')),
            'button_gap' => array(array(' form .ff_submit_btn_wrapper', 'margin-top', 'px')),
            'focus_color' => array(array(' form .ff-el-form-control:focus', 'border-color', 'raw'), array(' form .ff-el-form-control:focus', 'box-shadow', 'focus-ring')),
            'error_color' => array(array(' form .ff-el-is-error .error', 'color', 'raw'), array(' form .ff-el-is-error .ff-el-form-control', 'border-color', 'raw')),
            'success_color' => array(array(' .ff-message-success', 'color', 'raw')),
        );
    }

    /**
     * Safety rules for long submit labels inside narrow form containers.
     * These apply only while a non-empty custom design is in use.
     * Share the declarations with the live preview to avoid CSS differences.
     *
     * @return array<string, string>
     */
    public static function responsive_button_properties()
    {
        return array(
            'max-width'     => '100%',
            'min-width'     => '0',
            'box-sizing'    => 'border-box',
            'white-space'   => 'normal',
            'overflow-wrap' => 'anywhere',
            'word-break'    => 'normal',
            'height'        => 'auto',
            'line-height'   => '1.4',
            'text-align'    => 'center',
        );
    }

    public static function css_value($value, $conversion)
    {
        if ('solid' === $conversion) {
            return 'solid';
        }
        if ('px' === $conversion) {
            return $value . 'px';
        }
        if ('flex-align' === $conversion) {
            return 'left' === $value ? 'flex-start' : ('right' === $value ? 'flex-end' : 'center');
        }
        if ('focus-ring' === $conversion) {
            return '0 0 0 2px ' . $value . '33';
        }
        return (string) $value;
    }

    /**
     * !important is deliberately limited to user-defined overrides. Fluent
     * Forms' own per-form styler can use inline/high-specificity declarations;
     * omitted keys never change the original appearance.
     */
    public static function css_for_form($form_id, $raw_settings)
    {
        $form_id = absint($form_id);
        $settings = self::sanitize($raw_settings);
        if (!$form_id || !$settings) {
            return '';
        }
        // Target the stable wrapper emitted by Fluent Forms itself. The design
        // must work for shortcodes and block-rendered forms even if third-party
        // markup bypasses the optional vfcff2317 wrapper-class filter.
        $base = '.fluentform.fluentform_wrapper_' . $form_id;
        $rules = array();
        foreach (self::declaration_map() as $key => $declarations) {
            if (!array_key_exists($key, $settings)) {
                continue;
            }
            foreach ($declarations as $declaration) {
                list($suffix, $property, $conversion) = $declaration;
                $selector = $base . str_replace(' form ', ' form.fluent_form_' . $form_id . ' ', $suffix);
                if (!isset($rules[$selector])) {
                    $rules[$selector] = array();
                }
                $declaration_css = $property . ':' . self::css_value($settings[$key], $conversion) . '!important';
                $rules[$selector][] = $declaration_css;

                // Fluent Forms' native Elementor widget emits an !important
                // submit-button color with more specificity than the shared
                // form selector. Override only colors, inside that widget.
                // Gutenberg and shortcode output retain their original rules.
                if (in_array($key, array('button_bg', 'button_text', 'button_hover'), true)) {
                    $elementor_selector = '.elementor-widget-fluent-form-widget .fluentform-widget-wrapper ' . $selector;
                    if (!isset($rules[$elementor_selector])) {
                        $rules[$elementor_selector] = array();
                    }
                    $rules[$elementor_selector][] = $declaration_css;
                }
            }
        }
        // Keep long labels inside the submit button, even when Fluent Forms
        // or a page builder specifies no wrapping or a fixed button height.
        // The regular form selector covers shortcodes and Gutenberg; the
        // Elementor-specific selector also wins its widget-level !important.
        $submit_selector = $base . ' form.fluent_form_' . $form_id . ' .ff_submit_btn_wrapper .ff-btn-submit';
        $submit_properties = array();
        foreach (self::responsive_button_properties() as $property => $value) {
            $submit_properties[] = $property . ':' . $value . '!important';
        }
        $rules[$submit_selector] = array_merge(isset($rules[$submit_selector]) ? $rules[$submit_selector] : array(), $submit_properties);
        $elementor_submit_selector = '.elementor-widget-fluent-form-widget .fluentform-widget-wrapper ' . $submit_selector;
        $rules[$elementor_submit_selector] = array_merge(isset($rules[$elementor_submit_selector]) ? $rules[$elementor_submit_selector] : array(), $submit_properties);

        $css = '';
        foreach ($rules as $selector => $declarations) {
            $css .= $selector . '{' . implode(';', $declarations) . "}\n";
        }
        return $css;
    }

    public static function build_site_css()
    {
        $form_ids = VFCFF2317_Designs::active_ids();
        if (!is_array($form_ids)) {
            return '';
        }
        $css = '';
        foreach (array_unique(array_map('absint', $form_ids)) as $form_id) {
            $css .= self::css_for_form($form_id, VFCFF2317_Designs::published($form_id));
        }
        return $css;
    }

    /**
     * Write a single static CSS file, avoiding stylesheet generation on visitors' requests.
     */
    public static function rebuild_stylesheet()
    {
        $css = "/* Generated by DalaForms. Do not edit directly. */\n" . self::build_site_css();
        update_option('vfcff2317_css_revision', substr(hash('sha256', $css), 0, 12), false);
        $uploads = wp_upload_dir();
        if (!empty($uploads['error'])) {
            update_option('vfcff2317_css_file_available', false, false);
            return false;
        }
        $directory = trailingslashit($uploads['basedir']) . 'vfcff2317-styles';
        if (!is_dir($directory) && !wp_mkdir_p($directory)) {
            update_option('vfcff2317_css_file_available', false, false);
            return false;
        }
        // Use the WordPress filesystem API for writes and atomic replacement.
        // If the filesystem is unavailable, the existing public CSS endpoint
        // remains the fallback and no live styles are lost.
        if (!function_exists('WP_Filesystem')) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        if (!WP_Filesystem()) {
            update_option('vfcff2317_css_file_available', false, false);
            return false;
        }
        global $wp_filesystem;
        if (!$wp_filesystem || !is_object($wp_filesystem)) {
            update_option('vfcff2317_css_file_available', false, false);
            return false;
        }

        $file = trailingslashit($directory) . 'frontend.css';
        $temp = trailingslashit($directory) . 'vfcff2317-' . wp_generate_password(16, false, false) . '.tmp';
        $permissions = defined('FS_CHMOD_FILE') ? FS_CHMOD_FILE : 0644;
        $written = $wp_filesystem->put_contents($temp, $css, $permissions);
        if ($written) {
            $written = $wp_filesystem->move($temp, $file, true);
        }
        if (!$written && $wp_filesystem->exists($temp)) {
            $wp_filesystem->delete($temp);
        }
        update_option('vfcff2317_css_file_available', (bool) $written, false);
        return (bool) $written;
    }
}
