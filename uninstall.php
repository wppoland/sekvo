<?php
/**
 * Uninstall cleanup for Followup.
 *
 * Runs when the plugin is deleted from wp-admin. Removes the options Followup
 * creates and the `_followup_sent_*` flags it wrote on orders. Order content itself
 * is never touched.
 *
 * @package Followup
 */

declare(strict_types=1);

defined('WP_UNINSTALL_PLUGIN') || exit;

/**
 * Remove this plugin's options from the current site.
 */
function followup_uninstall_site(): void
{
    delete_option('followup_settings');
    delete_option('followup_db_version');
    // The install floor: the timestamp the sender refuses to reach back past, the
    // last re-activation each step measures its own delay back from, and how far
    // the last run read without being able to send.
    delete_option('followup_install_floor');
    delete_option('followup_reactivated_at');
    delete_option('followup_scan_offset');
    delete_option('followup_unsubscribed');

    // Send flags on orders, in both order stores (classic posts and HPOS).
    global $wpdb;
    $like = $wpdb->esc_like('_followup_sent_') . '%';
    $wpdb->query($wpdb->prepare("DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $like)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
    $hpos = $wpdb->prefix . 'wc_orders_meta';
    if ($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $hpos)) === $hpos) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $wpdb->query($wpdb->prepare("DELETE FROM {$hpos} WHERE meta_key LIKE %s", $like)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery,WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }
}

// Options are per site, so a network uninstall has to visit every site.
if (is_multisite()) {
    foreach (get_sites(['fields' => 'ids', 'number' => 0]) as $followup_site_id) {
        switch_to_blog((int) $followup_site_id);
        followup_uninstall_site();
        restore_current_blog();
    }
    unset($followup_site_id);
} else {
    followup_uninstall_site();
}

// The PRO banner's dismissal is stored per user, so it belongs to the
// plugin rather than to the site content. User meta is global, not
// per-site, which is why this uses delete_metadata's \$delete_all rather
// than a loop over the users of one blog.
delete_metadata('user', 0, 'followup_pro_banner_dismissed', '', true);
