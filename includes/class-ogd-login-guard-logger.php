<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Login_Guard_Logger
{
    public static function table()
    {
        global $wpdb;
        return $wpdb->prefix . 'ogd_login_guard_log';
    }

    public static function install()
    {
        global $wpdb;
        $table = self::table();
        $charset = $wpdb->get_charset_collate();
        $sql = "CREATE TABLE $table (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            username varchar(191) NOT NULL DEFAULT '',
            ip_address varchar(100) NOT NULL DEFAULT '',
            result varchar(20) NOT NULL DEFAULT 'failure',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id)
        ) $charset;";
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
        update_option('ogd_login_guard_db_version', OGD_LOGIN_GUARD_VERSION);
    }

    public static function add($username, $ip, $result)
    {
        global $wpdb;
        $wpdb->insert(self::table(), array(
            'username' => (string) $username,
            'ip_address' => (string) $ip,
            'result' => $result === 'success' ? 'success' : 'failure',
            'created_at' => current_time('mysql'),
        ));
    }

    public static function get_entries($per_page = 15, $page = 1, $search = '')
    {
        global $wpdb;
        $table = self::table();
        $offset = ($page - 1) * $per_page;
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE username LIKE %s OR ip_address LIKE %s ORDER BY id DESC LIMIT %d OFFSET %d", $like, $like, $per_page, $offset));
        }
        return $wpdb->get_results($wpdb->prepare("SELECT * FROM $table ORDER BY id DESC LIMIT %d OFFSET %d", $per_page, $offset));
    }

    public static function count_entries($search = '')
    {
        global $wpdb;
        $table = self::table();
        if ($search !== '') {
            $like = '%' . $wpdb->esc_like($search) . '%';
            return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE username LIKE %s OR ip_address LIKE %s", $like, $like));
        }
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
    }

    public static function clear()
    {
        global $wpdb;
        $table = self::table();
        return $wpdb->query("DELETE FROM $table");
    }
}
