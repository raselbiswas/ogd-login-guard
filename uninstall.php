<?php

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

global $wpdb;

$wpdb->query("DROP TABLE IF EXISTS {$wpdb->prefix}ogd_login_guard_log");

delete_option('ogd_login_guard_settings');
delete_option('ogd_login_guard_db_version');
