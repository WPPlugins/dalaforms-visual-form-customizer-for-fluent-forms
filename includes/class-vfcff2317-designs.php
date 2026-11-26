<?php
/**
 * Persisted drafts and separately published design snapshots.
 *
 * @package DalaFormsForFluentForms
 */

if (!defined('ABSPATH')) {
    exit;
}

final class VFCFF2317_Designs
{
    const REGISTRY_KEY = 'vfcff2317_customized_forms';
    const ACTIVE_KEY = 'vfcff2317_active_forms';
    const STORAGE_KEY = 'vfcff2317_storage_version';

    /**
     * Preserve already-live designs when upgrading from the 0.1.0 preview.
     */
    public static function maybe_upgrade()
    {
        if ('2' === (string) get_option(self::STORAGE_KEY, '')) {
            return;
        }

        $active_ids = self::normalize_ids(get_option(self::ACTIVE_KEY, array()));
        $registry = self::normalize_ids(get_option(self::REGISTRY_KEY, array()));

        foreach ($active_ids as $form_id) {
            $saved = VFCFF2317_Styles::saved($form_id);
            if ($saved) {
                update_option(self::published_key($form_id), $saved, false);
                $registry[] = $form_id;
            }
        }

        update_option(self::REGISTRY_KEY, array_values(array_unique($registry)), false);
        update_option(self::STORAGE_KEY, '2', false);
    }

    private static function normalize_ids($ids)
    {
        if (!is_array($ids)) {
            return array();
        }
        return array_values(array_unique(array_filter(array_map('absint', $ids))));
    }

    public static function ids()
    {
        return self::normalize_ids(get_option(self::REGISTRY_KEY, array()));
    }

    public static function active_ids()
    {
        return self::normalize_ids(get_option(self::ACTIVE_KEY, array()));
    }

    public static function published_key($form_id)
    {
        return 'vfcff2317_published_' . absint($form_id);
    }

    public static function published($form_id)
    {
        return VFCFF2317_Styles::sanitize(get_option(self::published_key($form_id), array()));
    }

    public static function is_active($form_id)
    {
        return in_array(absint($form_id), self::active_ids(), true);
    }

    public static function has_unpublished_changes($form_id)
    {
        return VFCFF2317_Styles::saved($form_id) !== self::published($form_id);
    }

    public static function status($form_id)
    {
        if (self::is_active($form_id)) {
            return self::has_unpublished_changes($form_id) ? 'updates' : 'active';
        }
        if (self::published($form_id)) {
            return 'inactive';
        }
        if (VFCFF2317_Styles::saved($form_id)) {
            return 'draft';
        }
        return 'original';
    }

    private static function track($form_id)
    {
        $ids = self::ids();
        $has_design = VFCFF2317_Styles::saved($form_id) || self::published($form_id) || self::is_active($form_id);
        $ids = array_values(array_diff($ids, array(absint($form_id))));
        if ($has_design) {
            $ids[] = absint($form_id);
        }
        update_option(self::REGISTRY_KEY, $ids, false);
    }

    /**
     * Saving never changes the active website CSS.
     */
    public static function save_draft($form_id, $styles)
    {
        $form_id = absint($form_id);
        if (!$form_id) {
            return false;
        }
        update_option(VFCFF2317_Styles::option_key($form_id), VFCFF2317_Styles::sanitize($styles), false);
        self::track($form_id);
        return true;
    }

    /**
     * Enable publishes the current saved draft. Disable retains all snapshots.
     */
    public static function set_active($form_id, $enabled)
    {
        $form_id = absint($form_id);
        $active_ids = self::active_ids();
        if (!$form_id) {
            return false;
        }
        if ($enabled) {
            $draft = VFCFF2317_Styles::saved($form_id);
            if (!$draft) {
                return false;
            }
            update_option(self::published_key($form_id), $draft, false);
            $active_ids[] = $form_id;
        } else {
            $active_ids = array_values(array_diff($active_ids, array($form_id)));
        }
        update_option(self::ACTIVE_KEY, self::normalize_ids($active_ids), false);
        self::track($form_id);
        VFCFF2317_Styles::rebuild_stylesheet();
        return true;
    }

    /**
     * A live design can be updated deliberately, never via Save Changes.
     */
    public static function publish_update($form_id)
    {
        $form_id = absint($form_id);
        $draft = VFCFF2317_Styles::saved($form_id);
        if (!$form_id || !self::is_active($form_id) || !$draft) {
            return false;
        }
        update_option(self::published_key($form_id), $draft, false);
        self::track($form_id);
        VFCFF2317_Styles::rebuild_stylesheet();
        return true;
    }

    public static function reset($form_id)
    {
        $form_id = absint($form_id);
        delete_option(VFCFF2317_Styles::option_key($form_id));
        delete_option(self::published_key($form_id));
        update_option(self::ACTIVE_KEY, array_values(array_diff(self::active_ids(), array($form_id))), false);
        update_option(self::REGISTRY_KEY, array_values(array_diff(self::ids(), array($form_id))), false);
        VFCFF2317_Styles::rebuild_stylesheet();
    }
}
