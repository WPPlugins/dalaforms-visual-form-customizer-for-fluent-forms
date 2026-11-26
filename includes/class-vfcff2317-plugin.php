<?php
/**
 * Administrative UI and Fluent Forms integration.
 *
 * @package DalaFormsForFluentForms
 */

if (!defined('ABSPATH')) {
    exit;
}

final class VFCFF2317_Plugin
{
    private static $instance;
    private $menu_hook = '';
    private $designs_hook = '';

    public static function init()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }
    }

    private function __construct()
    {
        VFCFF2317_Designs::maybe_upgrade();
        $this->maybe_refresh_stylesheet();
        add_action('admin_menu', array($this, 'register_menu'), 60);
        add_action('admin_enqueue_scripts', array($this, 'admin_assets'));
        add_action('fluentform/after_form_navigation_editor', array($this, 'editor_shortcut'));
        add_filter('fluentform/form_wrapper_classes', array($this, 'form_wrapper_classes'), 10, 2);
        // Attach the published stylesheet when Fluent Forms actually renders.
        // This covers both shortcode output and Gutenberg block previews, even
        // when the form is rendered after wp_head() or inside an editor iframe.
        add_action('fluentform/after_form_render', array($this, 'rendered_form_assets'), 100, 1);
        add_action('admin_post_vfcff2317_form_preview', array($this, 'render_preview'));
        add_action('wp_ajax_vfcff2317_save', array($this, 'ajax_save'));
        add_action('wp_ajax_vfcff2317_reset', array($this, 'ajax_reset'));
        add_action('wp_ajax_vfcff2317_delete_design', array($this, 'ajax_delete_design'));
        add_action('current_screen', array($this, 'isolate_admin_notices'));
        add_filter('admin_body_class', array($this, 'admin_body_class'));
        add_action('wp_ajax_vfcff2317_set_active', array($this, 'ajax_set_active'));
        add_action('wp_ajax_vfcff2317_publish_update', array($this, 'ajax_publish_update'));
        add_action('wp_ajax_vfcff2317_preview_css', array($this, 'ajax_preview_css'));
        add_action('wp_ajax_nopriv_vfcff2317_site_css', array($this, 'ajax_site_css'));
        add_action('wp_ajax_vfcff2317_site_css', array($this, 'ajax_site_css'));
    }

    /**
     * A plugin update can change the CSS generator; rebuild saved live designs
     * once so active forms do not keep an obsolete stylesheet on disk.
     */
    private function maybe_refresh_stylesheet()
    {
        $generator_revision = VFCFF2317_VERSION . '-' . VFCFF2317_Styles::GENERATOR_REVISION;
        if ($generator_revision === (string) get_option('vfcff2317_css_generator_version', '')) {
            return;
        }
        if (VFCFF2317_Designs::active_ids()) {
            VFCFF2317_Styles::rebuild_stylesheet();
        }
        update_option('vfcff2317_css_generator_version', $generator_revision, false);
    }

    private function available()
    {
        return function_exists('fluentFormApi') && class_exists('FluentForm\\App\\Api\\Form');
    }

    private function allowed($form_id = 0)
    {
        if (!current_user_can('manage_options')) {
            return false;
        }
        if ($form_id && class_exists('FluentForm\\App\\Services\\Manager\\FormManagerService')) {
            return \FluentForm\App\Services\Manager\FormManagerService::hasFormPermission($form_id);
        }
        return true;
    }

    private function get_form($form_id)
    {
        if (!$form_id || !$this->available() || !$this->allowed($form_id)) {
            return null;
        }
        try {
            return fluentFormApi('forms')->find($form_id);
        } catch (\Throwable $error) {
            return null;
        }
    }

    /**
     * Keep other plugins' notices off our screens without altering any other
     * WordPress admin pages. Our own inline feedback is not an admin notice.
     */
    public function isolate_admin_notices($screen)
    {
        if (!isset($screen->id) || !in_array($screen->id, array($this->menu_hook, $this->designs_hook), true)) {
            return;
        }
        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');
        remove_all_actions('network_admin_notices');
        remove_all_actions('user_admin_notices');
    }

    public function admin_body_class($classes)
    {
        $screen = get_current_screen();
        if ($screen && in_array($screen->id, array($this->menu_hook, $this->designs_hook), true)) {
            $classes .= ' vfcff2317-admin-screen';
        }
        return $classes;
    }

    public function register_menu()
    {
        // The design dashboard is the plugin landing screen.
        $this->menu_hook = add_menu_page(
            __('DalaForms', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            __('DalaForms', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'manage_options',
            'vfcff2317-designs',
            array($this, 'admin_page'),
            VFCFF2317_URL . 'assets/images/icon-menu-20x20.png',
            57
        );
        add_submenu_page(
            'vfcff2317-designs',
            __('Custom Designs', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            __('Custom Designs', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'manage_options',
            'vfcff2317-designs',
            array($this, 'admin_page')
        );
        $this->designs_hook = add_submenu_page(
            'vfcff2317-designs',
            __('All Forms', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            __('All Forms', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'manage_options',
            'vfcff2317-forms',
            array($this, 'admin_page')
        );
    }

    public function admin_assets($hook)
    {
        $is_editor = isset($_GET['page']) && is_string($_GET['page']) && 'fluent_forms' === sanitize_key(wp_unslash($_GET['page'])); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin page routing, no state changes.
        if ($this->menu_hook !== $hook && $this->designs_hook !== $hook && !$is_editor) {
            return;
        }
        wp_enqueue_style('vfcff2317-admin', VFCFF2317_URL . 'assets/css/admin.css', array(), VFCFF2317_VERSION);
        if ($this->menu_hook === $hook || $this->designs_hook === $hook) {
            wp_enqueue_script('vfcff2317-admin', VFCFF2317_URL . 'assets/js/admin.js', array(), VFCFF2317_VERSION, true);
        }
    }

    /**
     * Print a real, external WordPress stylesheet alongside the rendered form.
     *
     * An enqueue during wp_enqueue_scripts alone is not reliable when a form
     * is inserted later by a shortcode or a block editor preview. Fluent Forms
     * calls fluentform/after_form_render while buffering its form HTML, so a
     * stylesheet printed here is included in the form result itself.
     * WordPress prevents duplicate output of the same handle per request.
     *
     * @param object $form The Fluent Forms model.
     */
    public function rendered_form_assets($form)
    {
        if (defined('VFCFF2317_IS_PREVIEW') && VFCFF2317_IS_PREVIEW) {
            // The isolated preview uses its own private design stylesheet.
            return;
        }

        $form_id = isset($form->id) ? absint($form->id) : 0;
        if (!$form_id) {
            return;
        }

        // Tag public pages that contain the form, including inactive designs.
        // Publish Update and actual activation changes purge this tag.
        // Private drafts never trigger a purge.
        // The LiteSpeed API hook is harmless when LiteSpeed is not installed.
        if (!is_admin()) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- External LiteSpeed Cache action; its name is defined by LiteSpeed.
            do_action('litespeed_tag_add', 'vfcff2317_form_' . $form_id);
        }

        if (!VFCFF2317_Designs::is_active($form_id) || !VFCFF2317_Designs::published($form_id)) {
            return;
        }

        // The CSS response is generated from the published snapshot only;
        // draft changes are never disclosed or applied to the public site.
        $revision = (string) get_option('vfcff2317_css_revision', VFCFF2317_VERSION);
        $url = add_query_arg(
            array(
                'action' => 'vfcff2317_site_css',
                'form_id' => $form_id,
                'revision' => $revision,
            ),
            admin_url('admin-ajax.php')
        );
        $handle = 'vfcff2317-form-' . $form_id;
        wp_enqueue_style($handle, $url, array(), $revision);
        // Use the official WP style loader, but guarantee that its external
        // <link> is part of the form output regardless of theme/head timing.
        wp_print_styles(array($handle));
    }

    public function form_wrapper_classes($classes, $form)
    {
        $form_id = isset($form->id) ? absint($form->id) : 0;
        if ($form_id && (VFCFF2317_Designs::is_active($form_id) || (defined('VFCFF2317_IS_PREVIEW') && VFCFF2317_IS_PREVIEW))) {
            $classes .= ' vfcff2317-form-' . $form_id;
        }
        return $classes;
    }

    public function editor_shortcut($form_id)
    {
        $form_id = absint($form_id);
        if (!$form_id || !$this->get_form($form_id)) {
            return;
        }
        $url = add_query_arg(array('page' => 'vfcff2317-forms', 'form_id' => $form_id), admin_url('admin.php'));
        printf(
            '<a class="button vfcff2317-shortcut" href="%s">%s</a>',
            esc_url($url),
            esc_html__('Customize Design', 'dalaforms-visual-form-customizer-for-fluent-forms')
        );
    }

    public function admin_page()
    {
        if (!$this->allowed()) {
            wp_die(esc_html__('You are not allowed to manage these settings.', 'dalaforms-visual-form-customizer-for-fluent-forms'));
        }
        $form_id = isset($_GET['form_id']) ? absint(wp_unslash($_GET['form_id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only lookup; actions require their own nonce.
        $page = isset($_GET['page']) && is_string($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : 'vfcff2317-designs'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin navigation.
        echo '<div class="wrap vfcff2317-app">';
        echo '<header class="vfcff2317-header"><span class="vfcff2317-mark"><img src="' . esc_url(VFCFF2317_URL . 'assets/images/icon-128x128.png') . '" alt="" width="52" height="52" aria-hidden="true"></span><div>';
        echo '<h1>' . esc_html__('DalaForms – Visual Form Customizer for Fluent Forms', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</h1>';
        echo '<p>' . esc_html__('Beautiful forms, designed your way. Preview first, publish when ready.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p>';
        echo '</div><span class="vfcff2317-version">v' . esc_html(VFCFF2317_VERSION) . '</span></header>';
        $this->render_page_navigation($page);
        if (!$this->available()) {
            $this->empty_state(
                __('Fluent Forms is required', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                __('Install and activate Fluent Forms to customize your existing forms.', 'dalaforms-visual-form-customizer-for-fluent-forms')
            );
        } elseif ('vfcff2317-designs' === $page) {
            $this->render_designs();
        } elseif ($form_id) {
            $form = $this->get_form($form_id);
            if ($form) {
                $this->render_editor($form);
            } else {
                $this->empty_state(
                    __('Form not available', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                    __('This form could not be found or you do not have access to it.', 'dalaforms-visual-form-customizer-for-fluent-forms')
                );
            }
        } else {
            $this->render_forms();
        }
        echo '</div>';
    }

    private function render_page_navigation($page)
    {
        $items = array(
            'vfcff2317-designs' => __('Custom Designs', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'vfcff2317-forms' => __('All Forms', 'dalaforms-visual-form-customizer-for-fluent-forms'),
        );
        echo '<nav class="vfcff2317-page-nav" aria-label="' . esc_attr__('Customizer navigation', 'dalaforms-visual-form-customizer-for-fluent-forms') . '">';
        foreach ($items as $slug => $label) {
            $url = add_query_arg('page', $slug, admin_url('admin.php'));
            echo '<a class="vfcff2317-nav-link ' . ($page === $slug ? 'is-active' : '') . '" href="' . esc_url($url) . '" ' . ($page === $slug ? 'aria-current="page"' : '') . '>' . esc_html($label) . '</a>';
        }
        echo '</nav>';
    }

    private function status_label($state)
    {
        $labels = array(
            'original' => __('Original', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'draft' => __('Draft', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'inactive' => __('Inactive', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'active' => __('Active', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'updates' => __('Unpublished changes', 'dalaforms-visual-form-customizer-for-fluent-forms'),
        );
        return isset($labels[$state]) ? $labels[$state] : $labels['original'];
    }

    private function render_status($form_id)
    {
        $state = VFCFF2317_Designs::status($form_id);
        echo '<span class="vfcff2317-status vfcff2317-status-' . esc_attr($state) . '" data-design-state-label="' . esc_attr($form_id) . '">' . esc_html($this->status_label($state)) . '</span>';
    }

    private function state_payload($form_id)
    {
        $status = VFCFF2317_Designs::status($form_id);
        return array(
            'active' => VFCFF2317_Designs::is_active($form_id),
            'status' => $status,
            'label' => $this->status_label($status),
            'draft' => VFCFF2317_Styles::saved($form_id),
            'published' => VFCFF2317_Designs::published($form_id),
        );
    }

    private function render_activation_switch($form_id, $context)
    {
        $active = VFCFF2317_Designs::is_active($form_id);
        $title = $active
            ? __('Deactivate design', 'dalaforms-visual-form-customizer-for-fluent-forms')
            : __('Activate saved design', 'dalaforms-visual-form-customizer-for-fluent-forms');
        echo '<button type="button" role="switch" aria-checked="' . ($active ? 'true' : 'false') . '"'
            . ' class="vfcff2317-activation-switch ' . ($active ? 'is-on' : '') . '"'
            . ' data-active-form="' . esc_attr($form_id) . '"'
            . ' data-switch-context="' . esc_attr($context) . '"'
            . ' aria-label="' . esc_attr($title) . '">'
            . '<span class="vfcff2317-switch-track" aria-hidden="true"><span class="vfcff2317-switch-thumb"></span></span>'
            . '<span class="vfcff2317-switch-text" aria-hidden="true">' . ($active ? 'ON' : 'OFF') . '</span></button>';
    }

    /**
     * List only forms with a saved draft or an existing published design.
     */
    private function render_design_summary($ids)
    {
        $counts = array('active' => 0, 'draft' => 0, 'inactive' => 0, 'updates' => 0);
        foreach ($ids as $id) {
            $state = VFCFF2317_Designs::status($id);
            if (isset($counts[$state])) {
                $counts[$state]++;
            }
        }
        $items = array(
            array('key' => 'saved', 'label' => __('Saved designs', 'dalaforms-visual-form-customizer-for-fluent-forms'), 'value' => count($ids), 'icon' => 'dashicons-admin-customizer'),
            array('key' => 'live', 'label' => __('Live designs', 'dalaforms-visual-form-customizer-for-fluent-forms'), 'value' => $counts['active'] + $counts['updates'], 'icon' => 'dashicons-visibility'),
            array('key' => 'unpublished', 'label' => __('Unpublished work', 'dalaforms-visual-form-customizer-for-fluent-forms'), 'value' => $counts['draft'] + $counts['updates'], 'icon' => 'dashicons-edit'),
        );
        echo '<div class="vfcff2317-summary" aria-label="' . esc_attr__('Design overview', 'dalaforms-visual-form-customizer-for-fluent-forms') . '">';
        foreach ($items as $item) {
            echo '<div class="vfcff2317-summary-item"><span class="dashicons ' . esc_attr($item['icon']) . '" aria-hidden="true"></span><div><strong>' . esc_html($item['value']) . '</strong><span>' . esc_html($item['label']) . '</span></div></div>';
        }
        echo '</div>';
    }

    private function render_designs()
    {
        $ids = VFCFF2317_Designs::ids();
        $available = array();
        foreach ($ids as $id) {
            $form = $this->get_form($id);
            if ($form) {
                $available[] = $form;
            }
        }
        $saved_ids = array_map(static function ($form) { return absint($form->id); }, $available);
        $this->render_design_summary($saved_ids);
        echo '<section class="vfcff2317-panel vfcff2317-list-panel">';
        echo '<div class="vfcff2317-panel-heading"><div><h2>' . esc_html__('Custom Designs', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</h2>';
        echo '<p>' . esc_html__('Every design in one place. Keep drafts private, or activate them when you are ready.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p></div>';
        echo '<a class="button button-primary vfcff2317-primary-cta" href="' . esc_url(add_query_arg('page', 'vfcff2317-forms', admin_url('admin.php'))) . '"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span>' . esc_html__('Customize a Form', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</a></div>';
        echo '<div id="vfcff2317-designs-feedback" class="vfcff2317-feedback" role="status" aria-live="polite" hidden></div>';
        if (!$available) {
            $this->empty_state(
                __('Your design library is waiting', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                __('Choose a form in All Forms, explore a preset, and save your first draft. Nothing goes live until you activate it.', 'dalaforms-visual-form-customizer-for-fluent-forms')
            );
        } else {
            echo '<div class="vfcff2317-table-scroll"><table class="vfcff2317-table vfcff2317-designs-table"><thead><tr>';
            echo '<th scope="col">' . esc_html__('Form name', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th>';
            echo '<th scope="col">' . esc_html__('Form ID', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th>';
            echo '<th scope="col">' . esc_html__('Design status', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th>';
            echo '<th scope="col">' . esc_html__('Website', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th>';
            echo '<th scope="col">' . esc_html__('Action', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th></tr></thead><tbody>';
            foreach ($available as $form) {
                $id = absint($form->id);
                $url = add_query_arg(array('page' => 'vfcff2317-forms', 'form_id' => $id), admin_url('admin.php'));
                echo '<tr data-design-row="' . esc_attr($id) . '"><td><span class="vfcff2317-form-icon" aria-hidden="true">▤</span><strong>' . esc_html($form->title) . '</strong></td>';
                echo '<td>#' . esc_html($id) . '</td><td>'; $this->render_status($id); echo '</td>';
                echo '<td>'; $this->render_activation_switch($id, 'list'); echo '</td>';
                echo '<td><div class="vfcff2317-row-actions"><a class="button vfcff2317-button-outline" href="' . esc_url($url) . '">' . esc_html__('Edit Design', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</a>';
                echo '<button type="button" class="button vfcff2317-delete-action" data-delete-form="' . esc_attr($id) . '" data-form-name="' . esc_attr($form->title) . '">' . esc_html__('Delete', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button></div></td></tr>';
            }
            echo '</tbody></table></div>';
        }
        echo '</section>';
        echo '<dialog id="vfcff2317-delete-dialog" class="vfcff2317-delete-dialog" aria-labelledby="vfcff2317-delete-title" aria-describedby="vfcff2317-delete-description">';
        echo '<h2 id="vfcff2317-delete-title">' . esc_html__('Delete custom design?', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</h2>';
        echo '<p id="vfcff2317-delete-description">' . esc_html__('You are about to remove the saved and published design for', 'dalaforms-visual-form-customizer-for-fluent-forms') . ' <strong id="vfcff2317-delete-name"></strong>.</p>';
        echo '<p>' . esc_html__('The original Fluent Forms appearance will be restored. The form, its fields, and all submissions will remain untouched.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p>';
        echo '<div class="vfcff2317-dialog-actions"><button type="button" class="button" id="vfcff2317-delete-cancel">' . esc_html__('Cancel', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button>';
        echo '<button type="button" class="button vfcff2317-confirm-delete" id="vfcff2317-delete-confirm">' . esc_html__('Delete Design', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button></div></dialog>';
        echo '<div id="vfcff2317-list-data" data-ajax-url="' . esc_url(admin_url('admin-ajax.php')) . '" data-nonce="' . esc_attr(wp_create_nonce('vfcff2317_editor')) . '"></div>';
    }

    private function empty_state($title, $text)
    {
        echo '<section class="vfcff2317-empty"><span class="dashicons dashicons-feedback" aria-hidden="true"></span><h2>';
        echo esc_html($title) . '</h2><p>' . esc_html($text) . '</p></section>';
    }

    private function render_forms()
    {
        $search = isset($_GET['s']) && is_string($_GET['s']) ? sanitize_text_field(wp_unslash($_GET['s'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Search-only GET, does not modify data.
        $page = isset($_GET['paged']) ? max(1, absint(wp_unslash($_GET['paged']))) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Pagination-only GET.
        $results = array('data' => array(), 'last_page' => 1);
        try {
            $results = fluentFormApi('forms')->forms(array(
                'search' => $search,
                'per_page' => 25,
                'page' => $page,
            ));
        } catch (\Throwable $error) {
            // An empty list is safer than exposing implementation details.
        }
        $forms = !empty($results['data']) && is_array($results['data']) ? $results['data'] : array();
        echo '<section class="vfcff2317-panel vfcff2317-list-panel"><div class="vfcff2317-panel-heading"><div><h2>';
        echo esc_html__('Forms', 'dalaforms-visual-form-customizer-for-fluent-forms');
        echo '</h2><p>' . esc_html__('Choose an existing Fluent Forms module to create or edit its visual design.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p></div>';
        echo '<form method="get" class="vfcff2317-search"><input type="hidden" name="page" value="vfcff2317-forms">';
        echo '<label class="screen-reader-text" for="vfcff2317-search">' . esc_html__('Search forms', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</label>';
        echo '<input id="vfcff2317-search" type="search" name="s" placeholder="' . esc_attr__('Search forms...', 'dalaforms-visual-form-customizer-for-fluent-forms') . '" value="' . esc_attr($search) . '">';
        echo '<button class="button" type="submit">' . esc_html__('Search', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button></form></div>';
        echo '<div class="vfcff2317-form-workflow" aria-label="' . esc_attr__('How it works', 'dalaforms-visual-form-customizer-for-fluent-forms') . '">';
        echo '<span><b>1</b>' . esc_html__('Choose a form', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span>';
        echo '<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>';
        echo '<span><b>2</b>' . esc_html__('Design & preview', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span>';
        echo '<span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>';
        echo '<span><b>3</b>' . esc_html__('Save, then activate', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span>';
        echo '</div>';
        if (!$forms) {
            $this->empty_state(
                __('No matching forms', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                __('Create a form in Fluent Forms or try a different search.', 'dalaforms-visual-form-customizer-for-fluent-forms')
            );
        } else {
            echo '<div class="vfcff2317-table-scroll"><table class="vfcff2317-table"><thead><tr><th scope="col">' . esc_html__('Form name', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th><th scope="col">' . esc_html__('ID', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th><th scope="col">' . esc_html__('Status', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th><th scope="col">' . esc_html__('Action', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</th></tr></thead><tbody>';
            foreach ($forms as $form) {
                $id = absint($form->id);
                $url = add_query_arg(array('page' => 'vfcff2317-forms', 'form_id' => $id), admin_url('admin.php'));
                echo '<tr><td><span class="vfcff2317-form-icon" aria-hidden="true">▤</span><strong>' . esc_html($form->title) . '</strong></td><td>#' . esc_html($id) . '</td><td>';
                $this->render_status($id);
                echo '</td><td><a class="button vfcff2317-button-outline" href="' . esc_url($url) . '">' . esc_html__('Customize', 'dalaforms-visual-form-customizer-for-fluent-forms') . ' <span aria-hidden="true">→</span></a></td></tr>';
            }
            echo '</tbody></table></div>';
            $last = max(1, isset($results['last_page']) ? absint($results['last_page']) : 1);
            if ($last > 1) {
                echo '<nav class="vfcff2317-pagination" aria-label="' . esc_attr__('Form list pages', 'dalaforms-visual-form-customizer-for-fluent-forms') . '">';
                for ($i = max(1, $page - 2); $i <= min($last, $page + 2); $i++) {
                    $url = add_query_arg(array('page' => 'vfcff2317-forms', 'paged' => $i, 's' => $search), admin_url('admin.php'));
                    echo '<a class="button ' . ($i === $page ? 'button-primary' : '') . '" href="' . esc_url($url) . '">' . esc_html($i) . '</a>';
                }
                echo '</nav>';
            }
        }
        echo '</section>';
    }

    /**
     * All UI controls are defined centrally and share the sanitized schema.
     */
    private function controls()
    {
        return array(
            'Container' => array(
                'container_bg' => __('Background color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'container_border' => __('Border color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'container_border_width' => __('Border width', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'container_radius' => __('Border radius', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'container_padding' => __('Inner padding', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            ),
            'Fields' => array(
                'field_bg' => __('Field background', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'field_border' => __('Field border color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'field_border_width' => __('Field border width', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'field_radius' => __('Field radius', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'field_min_height' => __('Field minimum height', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'field_text' => __('Field text color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'placeholder' => __('Placeholder color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            ),
            'Typography' => array(
                'label_color' => __('Label color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'label_size' => __('Label font size', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'field_font_size' => __('Input font size', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'label_weight' => __('Label font weight', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'required_color' => __('Required marker color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            ),
            'Buttons' => array(
                'button_bg' => __('Button background', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'button_text' => __('Button text color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'button_radius' => __('Button radius', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'button_padding' => __('Vertical padding', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'button_hover' => __('Hover background', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'button_align' => __('Button alignment', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            ),
            'Spacing' => array(
                'field_gap' => __('Spacing between fields', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'label_gap' => __('Spacing after labels', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'button_gap' => __('Spacing before button', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            ),
            'States' => array(
                'focus_color' => __('Focus color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'error_color' => __('Error color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
                'success_color' => __('Success message color', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            ),
        );
    }

    private function render_editor($form)
    {
        $form_id = absint($form->id);
        $settings = VFCFF2317_Styles::saved($form_id);
        $published_settings = VFCFF2317_Designs::published($form_id);
        $is_active = VFCFF2317_Designs::is_active($form_id);
        $nonce = wp_create_nonce('vfcff2317_editor');
        $preview_url = add_query_arg(array(
            'action' => 'vfcff2317_form_preview',
            'form_id' => $form_id,
            '_wpnonce' => wp_create_nonce('vfcff2317_frame_' . $form_id),
        ), admin_url('admin-post.php'));
        $admin_url = add_query_arg('page', 'vfcff2317-designs', admin_url('admin.php'));
        $defaults = VFCFF2317_Styles::schema();

        echo '<section id="vfcff2317-workspace" class="vfcff2317-workspace"';
        echo ' data-form-id="' . esc_attr($form_id) . '"';
        echo ' data-settings="' . esc_attr(wp_json_encode($settings)) . '"';
        echo ' data-published="' . esc_attr(wp_json_encode($published_settings)) . '"';
        echo ' data-active="' . ($is_active ? '1' : '0') . '"';
        echo ' data-schema="' . esc_attr(wp_json_encode($defaults)) . '"';
        echo ' data-ajax-url="' . esc_url(admin_url('admin-ajax.php')) . '"';
        echo ' data-nonce="' . esc_attr($nonce) . '"';
        echo ' data-blank-css="' . esc_url(VFCFF2317_URL . 'assets/css/blank.css') . '"';
        echo '>';

        echo '<div class="vfcff2317-workspace-toolbar"><div class="vfcff2317-workspace-title">';
        echo '<a class="vfcff2317-back" href="' . esc_url($admin_url) . '"><span aria-hidden="true">←</span> ' . esc_html__('Custom Designs', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</a>';
        echo '<div class="vfcff2317-title-line"><h2>' . esc_html($form->title) . '</h2><span class="vfcff2317-id-tag">#' . esc_html($form_id) . '</span></div>';
        echo '<p>' . esc_html__('Customize appearance only. Your original fields and submissions remain untouched.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p></div>';
        echo '<div class="vfcff2317-actions"><span id="vfcff2317-dirty" class="vfcff2317-dirty" hidden>' . esc_html__('Unsaved changes', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span>';
        echo '<button type="button" id="vfcff2317-reset" class="button vfcff2317-button-quiet">' . esc_html__('Reset Design', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button>';
        echo '<button type="button" id="vfcff2317-save" class="button button-primary"><span class="dashicons dashicons-saved" aria-hidden="true"></span>' . esc_html__('Save Draft', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button></div></div>';

        echo '<div class="vfcff2317-publication-card"><span class="vfcff2317-publication-indicator" aria-hidden="true"><span class="dashicons dashicons-admin-site-alt3"></span></span>';
        echo '<div class="vfcff2317-publication-details"><span class="vfcff2317-eyebrow">' . esc_html__('WEBSITE VISIBILITY', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span><strong id="vfcff2317-publish-heading">';
        echo $is_active ? esc_html__('Design is live', 'dalaforms-visual-form-customizer-for-fluent-forms') : esc_html__('Original form is live', 'dalaforms-visual-form-customizer-for-fluent-forms');
        echo '</strong><p id="vfcff2317-publish-description">';
        echo $is_active
            ? esc_html__('Your published version is visible. Save Draft will not change it until you publish an update.', 'dalaforms-visual-form-customizer-for-fluent-forms')
            : esc_html__('Save your work without changing the website. Activate Design when you are ready to go live.', 'dalaforms-visual-form-customizer-for-fluent-forms');
        echo '</p><p id="vfcff2317-publish-guide" class="vfcff2317-publish-guide" role="status" aria-live="polite">';
        echo $is_active
            ? esc_html__('To put new changes online: Save Draft, then click Publish Update.', 'dalaforms-visual-form-customizer-for-fluent-forms')
            : esc_html__('To put your design online: Save Draft, then switch Activate Design to ON.', 'dalaforms-visual-form-customizer-for-fluent-forms');
        echo '</p></div><div class="vfcff2317-publication-controls">';
        echo '<div class="vfcff2317-publish-switch-label"><strong>' . esc_html__('Activate Design', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</strong><span>' . esc_html__('Apply to website', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span></div>';
        $this->render_activation_switch($form_id, 'editor');
        echo '<button type="button" id="vfcff2317-publish-update" class="button vfcff2317-publish-button" ' . (!$is_active ? 'hidden' : 'disabled') . '>' . esc_html__('Publish Update', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button>';
        echo '</div></div>';
        echo '<div id="vfcff2317-feedback" class="vfcff2317-feedback" role="status" aria-live="polite" hidden></div>';

        $nav_icons = array('presets' => 'dashicons-art', 'container' => 'dashicons-screenoptions', 'fields' => 'dashicons-feedback', 'typography' => 'dashicons-editor-textcolor', 'buttons' => 'dashicons-button', 'spacing' => 'dashicons-editor-expand', 'states' => 'dashicons-yes-alt');
        $sections = array_merge(array('Presets'), array_keys($this->controls()));
        $section_labels = array(
            'Presets' => __('Presets', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'Container' => __('Container', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'Fields' => __('Fields', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'Typography' => __('Typography', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'Buttons' => __('Buttons', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'Spacing' => __('Spacing', 'dalaforms-visual-form-customizer-for-fluent-forms'),
            'States' => __('States', 'dalaforms-visual-form-customizer-for-fluent-forms'),
        );
        echo '<div class="vfcff2317-editor-grid"><nav class="vfcff2317-editor-nav" aria-label="' . esc_attr__('Customizer sections', 'dalaforms-visual-form-customizer-for-fluent-forms') . '">';
        echo '<span class="vfcff2317-nav-heading">' . esc_html__('QUICK START', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span>';
        foreach ($sections as $index => $section) {
            $id = sanitize_key($section);
            if (1 === $index) {
                echo '<span class="vfcff2317-nav-heading vfcff2317-nav-secondary">' . esc_html__('CUSTOMIZE', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span>';
            }
            echo '<button type="button" class="vfcff2317-section-button ' . (0 === $index ? 'is-active' : '') . '" data-section="' . esc_attr($id) . '" aria-pressed="' . (0 === $index ? 'true' : 'false') . '">';
            echo '<span class="dashicons ' . esc_attr($nav_icons[$id]) . '" aria-hidden="true"></span><span>' . esc_html($section_labels[$section]) . '</span>';
            echo '</button>';
        }
        echo '<div class="vfcff2317-nav-footer"><span class="dashicons dashicons-lock" aria-hidden="true"></span><span>' . esc_html__('Your changes stay private until you activate or publish.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span></div>';
        echo '</nav><div class="vfcff2317-editor-controls">';
        echo '<div class="vfcff2317-section is-active" data-section-panel="presets"><span class="vfcff2317-section-eyebrow">' . esc_html__('DESIGN LIBRARY', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span><h3>' . esc_html__('Choose a starting style', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</h3>';
        echo '<p>' . esc_html__('Begin with the original form, or select a preset and fine-tune every detail.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p>';
        echo '<div class="vfcff2317-presets">';
        foreach (array('original' => __('Original', 'dalaforms-visual-form-customizer-for-fluent-forms'), 'modern' => __('Modern', 'dalaforms-visual-form-customizer-for-fluent-forms'), 'minimal' => __('Minimal', 'dalaforms-visual-form-customizer-for-fluent-forms'), 'soft' => __('Soft', 'dalaforms-visual-form-customizer-for-fluent-forms'), 'corporate' => __('Corporate', 'dalaforms-visual-form-customizer-for-fluent-forms'), 'nature' => __('Nature', 'dalaforms-visual-form-customizer-for-fluent-forms')) as $slug => $name) {
            echo '<button type="button" class="vfcff2317-preset ' . ('original' === $slug && !$settings ? 'is-selected' : '') . '" data-preset="' . esc_attr($slug) . '" aria-pressed="' . ('original' === $slug && !$settings ? 'true' : 'false') . '">';
            echo '<span class="vfcff2317-preset-swatch vfcff2317-swatch-' . esc_attr($slug) . '" aria-hidden="true"><i></i><i></i><i></i></span><strong>' . esc_html($name) . '</strong><span class="vfcff2317-preset-check dashicons dashicons-yes-alt" aria-hidden="true"></span></button>';
        }
        echo '</div><p class="vfcff2317-tip"><span class="dashicons dashicons-info" aria-hidden="true"></span> ' . esc_html__('Selecting a preset replaces your current unsaved design choices. Your saved draft remains safe until you save again.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p></div>';

        foreach ($this->controls() as $section => $fields) {
            $id = sanitize_key($section);
            echo '<div class="vfcff2317-section" data-section-panel="' . esc_attr($id) . '" hidden><span class="vfcff2317-section-eyebrow">' . esc_html__('APPEARANCE', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span><h3>' . esc_html($section_labels[$section]) . '</h3>';
            echo '<p>' . esc_html__('Adjust the style below. Use Inherit to follow the original form for any setting.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p>';
            foreach ($fields as $key => $title) {
                $definition = $defaults[$key];
                $active_control = array_key_exists($key, $settings);
                $current = $active_control ? $settings[$key] : $definition['default'];
                $control_id = 'vfcff2317-control-' . $key;
                echo '<div class="vfcff2317-control" data-control="' . esc_attr($key) . '"><div class="vfcff2317-control-head"><label for="' . esc_attr($control_id) . '">' . esc_html($title) . '</label>';
                echo '<button type="button" class="vfcff2317-clear-control" data-clear="' . esc_attr($key) . '" ' . (!$active_control ? 'hidden' : '') . '>' . esc_html__('Inherit', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button></div>';
                if ('color' === $definition['type']) {
                    echo '<div class="vfcff2317-color-row"><input type="color" id="' . esc_attr($control_id) . '" data-setting="' . esc_attr($key) . '" value="' . esc_attr($current) . '"><span class="vfcff2317-color-value" data-color-readout="' . esc_attr($key) . '">' . esc_html(strtoupper((string) $current)) . '</span></div>';
                } elseif ('number' === $definition['type']) {
                    echo '<div class="vfcff2317-number-row"><input type="range" id="' . esc_attr($control_id) . '" data-setting="' . esc_attr($key) . '" min="' . esc_attr($definition['min']) . '" max="' . esc_attr($definition['max']) . '" value="' . esc_attr($current) . '"><output for="' . esc_attr($control_id) . '" data-output="' . esc_attr($key) . '">' . esc_html($current) . ' px</output></div>';
                } else {
                    echo '<select id="' . esc_attr($control_id) . '" data-setting="' . esc_attr($key) . '">';
                    foreach ($definition['values'] as $value) {
                        echo '<option value="' . esc_attr($value) . '" ' . selected((string) $current, $value, false) . '>' . esc_html(ucfirst($value)) . '</option>';
                    }
                    echo '</select>';
                }
                echo '</div>';
            }
            echo '</div>';
        }
        echo '</div><div class="vfcff2317-preview-pane"><div class="vfcff2317-preview-toolbar"><div class="vfcff2317-preview-head"><span class="vfcff2317-preview-icon dashicons dashicons-visibility" aria-hidden="true"></span><div><strong>' . esc_html__('Live Preview', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</strong><span>' . esc_html__('Real form rendering · changes are private', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</span></div></div>';
        echo '<div class="vfcff2317-preview-tools"><div class="vfcff2317-toggle" role="group" aria-label="' . esc_attr__('Compare appearance', 'dalaforms-visual-form-customizer-for-fluent-forms') . '">';
        echo '<button type="button" data-preview-mode="customized" class="is-active" aria-pressed="true">' . esc_html__('Your Design', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button>';
        echo '<button type="button" data-preview-mode="original" aria-pressed="false">' . esc_html__('Original', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button>';
        echo '<button type="button" data-preview-mode="published" aria-pressed="false" ' . (!$is_active ? 'hidden' : '') . '>' . esc_html__('Live Design', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button></div>';
        echo '<div class="vfcff2317-toggle vfcff2317-device-toggle" role="group" aria-label="' . esc_attr__('Device width', 'dalaforms-visual-form-customizer-for-fluent-forms') . '"><button type="button" data-device="desktop" class="is-active" aria-pressed="true"><span class="dashicons dashicons-desktop" aria-hidden="true"></span>' . esc_html__('Desktop', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button>';
        echo '<button type="button" data-device="mobile" aria-pressed="false"><span class="dashicons dashicons-smartphone" aria-hidden="true"></span>' . esc_html__('Mobile', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</button></div></div></div>';
        echo '<div class="vfcff2317-preview-guide" id="vfcff2317-preview-guide" aria-live="polite">' . esc_html__('You are previewing your design draft. Nothing changes on your website until you publish.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</div>';
        echo '<div class="vfcff2317-iframe-stage"><iframe id="vfcff2317-preview-frame" title="' . esc_attr__('Live form preview', 'dalaforms-visual-form-customizer-for-fluent-forms') . '" src="' . esc_url($preview_url) . '" loading="eager" sandbox="allow-scripts allow-same-origin"></iframe></div>';
        echo '<p class="vfcff2317-preview-note"><span class="dashicons dashicons-shield" aria-hidden="true"></span> ' . esc_html__('Safe preview: form submissions are disabled here.', 'dalaforms-visual-form-customizer-for-fluent-forms') . '</p></div></div></section>';
    }

    /**
     * Render only the selected Fluent Forms shortcode in an isolated document.
     *
     * The privileged admin-post endpoint bypasses front-end templates, theme
     * headers and footers, and page-builder output. Unlike the previous home
     * URL approach, it cannot accidentally display the website home page.
     */
    public function render_preview()
    {
        $form_id = isset($_GET['form_id']) ? absint(wp_unslash($_GET['form_id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only lookup; actions require their own nonce.
        $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';
        if (!$form_id || !$this->allowed($form_id) || !wp_verify_nonce($nonce, 'vfcff2317_frame_' . $form_id) || !$this->get_form($form_id)) {
            status_header(403);
            wp_die(esc_html__('This preview is not available.', 'dalaforms-visual-form-customizer-for-fluent-forms'));
        }

        // Add the scoped class even when the design has not been activated.
        if (!defined('VFCFF2317_IS_PREVIEW')) {
            define('VFCFF2317_IS_PREVIEW', true);
        }

        nocache_headers();
        header('X-Robots-Tag: noindex, nofollow', true);
        header('X-Content-Type-Options: nosniff', true);
        header('Content-Type: text/html; charset=' . get_bloginfo('charset'), true);

        // The actual form is rendered by Fluent Forms, not reconstructed here.
        // Render before printing assets because its shortcode enqueues CSS.
        $html = do_shortcode('[fluentform id="' . $form_id . '"]');

        // No submission handler is needed for a design-only preview.
        // The iframe sandbox and preview event handlers also block submits.
        wp_dequeue_script('fluent-form-submission');
        wp_enqueue_style('vfcff2317-preview', VFCFF2317_URL . 'assets/css/preview.css', array(), VFCFF2317_VERSION);
        wp_enqueue_script('vfcff2317-preview', VFCFF2317_URL . 'assets/js/preview.js', array(), VFCFF2317_VERSION, true);
        wp_enqueue_style('vfcff2317-preview-dynamic', VFCFF2317_URL . 'assets/css/blank.css', array('vfcff2317-preview'), VFCFF2317_VERSION);
        ?><!doctype html>
        <html <?php language_attributes(); ?>>
        <head>
            <meta charset="<?php echo esc_attr(get_bloginfo('charset')); ?>">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title><?php echo esc_html__('Live Form Preview', 'dalaforms-visual-form-customizer-for-fluent-forms'); ?></title>
            <?php
            // Print stylesheet resources only. Never run wp_head(): themes and
            // other plugins can inject site chrome through that hook.
            wp_print_styles();
            // Print registered script dependencies without calling wp_head().
            wp_print_head_scripts();
            ?>
        </head>
        <body class="vfcff2317-preview-body" data-editor-origin="<?php echo esc_url(admin_url('admin-ajax.php')); ?>" data-form-id="<?php echo esc_attr($form_id); ?>" data-style-schema="<?php echo esc_attr(wp_json_encode(VFCFF2317_Styles::schema())); ?>" data-declaration-map="<?php echo esc_attr(wp_json_encode(VFCFF2317_Styles::declaration_map())); ?>" data-button-fit="<?php echo esc_attr(wp_json_encode(VFCFF2317_Styles::responsive_button_properties())); ?>">
            <main class="vfcff2317-preview-content">
                <?php echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Trusted Fluent Forms shortcode renderer. ?>
            </main>
            <?php
            // Print shortcode-enqueued scripts without running wp_footer().
            // wp_footer() may print the theme footer, toolbar or chat widgets.
            wp_print_footer_scripts();
            ?>
        </body>
        </html><?php
        exit;
    }

    private function request_styles()
    {
        // Recheck in this helper as well as ajax_authorize(): security scanners
        // should not have to infer authorization across method boundaries.
        check_ajax_referer('vfcff2317_editor', 'nonce');
        $encoded = isset($_POST['styles']) && is_string($_POST['styles']) ? sanitize_textarea_field(wp_unslash($_POST['styles'])) : '';
        if (strlen($encoded) > 12000) {
            return array();
        }
        $decoded = json_decode($encoded, true);
        return VFCFF2317_Styles::sanitize($decoded);
    }

    private function ajax_authorize()
    {
        if (!check_ajax_referer('vfcff2317_editor', 'nonce', false) || !$this->allowed()) {
            wp_send_json_error(array('message' => __('Permission denied.', 'dalaforms-visual-form-customizer-for-fluent-forms')), 403);
        }
        $form_id = isset($_POST['form_id']) ? absint($_POST['form_id']) : 0;
        if (!$this->get_form($form_id)) {
            wp_send_json_error(array('message' => __('Form not found.', 'dalaforms-visual-form-customizer-for-fluent-forms')), 404);
        }
        return $form_id;
    }

    public function ajax_save()
    {
        $form_id = $this->ajax_authorize();
        $styles = $this->request_styles();
        VFCFF2317_Designs::save_draft($form_id, $styles);
        $state = $this->state_payload($form_id);
        $state['message'] = $state['active']
            ? __('Draft saved. Your live design is unchanged. Select Publish Update when you are ready.', 'dalaforms-visual-form-customizer-for-fluent-forms')
            : __('Draft saved. Your live form still uses the original Fluent Forms design. Activate your design to publish it.', 'dalaforms-visual-form-customizer-for-fluent-forms');
        wp_send_json_success($state);
    }

    public function ajax_set_active()
    {
        $form_id = $this->ajax_authorize();
        check_ajax_referer('vfcff2317_editor', 'nonce');
        $enabled = isset($_POST['enabled']) && '1' === sanitize_text_field(wp_unslash($_POST['enabled']));
        $was_active = VFCFF2317_Designs::is_active($form_id);
        if ($was_active !== $enabled) {
            if (!VFCFF2317_Designs::set_active($form_id, $enabled)) {
                wp_send_json_error(array('message' => __('Save a non-empty design before activating it.', 'dalaforms-visual-form-customizer-for-fluent-forms')), 400);
            }
            // A cached page can otherwise keep the previous form state after
            // toggling. Purge only pages tagged with this form, never the site.
            // Do not purge when the requested state is already in effect.
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- External LiteSpeed Cache action; its name is defined by LiteSpeed.
            do_action('litespeed_purge', 'vfcff2317_form_' . $form_id);
        }
        $state = $this->state_payload($form_id);
        $state['message'] = $enabled
            ? __('Design activated. Your saved style is now live on the website.', 'dalaforms-visual-form-customizer-for-fluent-forms')
            : __('Design deactivated. Visitors now see the original Fluent Forms design. Your work is preserved.', 'dalaforms-visual-form-customizer-for-fluent-forms');
        wp_send_json_success($state);
    }

    public function ajax_publish_update()
    {
        $form_id = $this->ajax_authorize();
        $has_changes = VFCFF2317_Designs::has_unpublished_changes($form_id);
        if (!VFCFF2317_Designs::publish_update($form_id)) {
            wp_send_json_error(array('message' => __('An active design with saved changes is required.', 'dalaforms-visual-form-customizer-for-fluent-forms')), 400);
        }

        // Invalidate only pages tagged with this form after a successful
        // Publish Update. Draft edits never trigger a purge.
        // Do not force a site-wide purge or require LiteSpeed to be installed.
        if ($has_changes) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- External LiteSpeed Cache action; its name is defined by LiteSpeed.
            do_action('litespeed_purge', 'vfcff2317_form_' . $form_id);
        }

        $state = $this->state_payload($form_id);
        $state['message'] = __('Update published. The latest saved design is now live.', 'dalaforms-visual-form-customizer-for-fluent-forms');
        wp_send_json_success($state);
    }

    public function ajax_reset()
    {
        $form_id = $this->ajax_authorize();
        VFCFF2317_Designs::reset($form_id);
        $state = $this->state_payload($form_id);
        $state['message'] = __('Saved and published styles removed. The original design is restored.', 'dalaforms-visual-form-customizer-for-fluent-forms');
        wp_send_json_success($state);
    }

    public function ajax_delete_design()
    {
        $form_id = $this->ajax_authorize();
        // Delete only this add-on's options; never delete the Fluent Forms form.
        VFCFF2317_Designs::reset($form_id);
        $state = $this->state_payload($form_id);
        $state['message'] = __('Custom design deleted. The original form is restored; form entries are unchanged.', 'dalaforms-visual-form-customizer-for-fluent-forms');
        wp_send_json_success($state);
    }

    public function ajax_preview_css()
    {
        $form_id = isset($_GET['form_id']) ? absint(wp_unslash($_GET['form_id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only lookup; actions require their own nonce.
        $nonce = isset($_GET['nonce']) ? sanitize_text_field(wp_unslash($_GET['nonce'])) : '';
        if (!$form_id || !$this->allowed($form_id) || !wp_verify_nonce($nonce, 'vfcff2317_editor') || !$this->get_form($form_id)) {
            status_header(403);
            exit;
        }
        $settings = array();
        if (isset($_GET['published'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview nonce is validated above.
            $settings = VFCFF2317_Designs::published($form_id);
        } elseif (isset($_GET['draft']) && is_string($_GET['draft'])) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Preview nonce is validated above.
            $raw = sanitize_textarea_field(wp_unslash($_GET['draft'])); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- Validated preview nonce at endpoint entry.
            if (strlen($raw) < 12000) {
                $settings = VFCFF2317_Styles::sanitize(json_decode($raw, true));
            }
        }
        nocache_headers();
        header('Content-Type: text/css; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo VFCFF2317_Styles::css_for_form($form_id, $settings); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized allowlisted CSS generator.
        exit;
    }

    public function ajax_site_css()
    {
        $form_id = isset($_GET['form_id']) ? absint(wp_unslash($_GET['form_id'])) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public read-only stylesheet; no state changes.
        $css = '';
        if ($form_id) {
            if (VFCFF2317_Designs::is_active($form_id)) {
                $css = VFCFF2317_Styles::css_for_form($form_id, VFCFF2317_Designs::published($form_id));
            }
        } else {
            // Preserve compatibility with existing links to the global CSS.
            $css = VFCFF2317_Styles::build_site_css();
        }
        header('Content-Type: text/css; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: public, max-age=300');
        echo $css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Sanitized allowlisted CSS generator.
        exit;
    }
}
