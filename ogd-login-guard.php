<?php
/*
Plugin Name: OGD Login Guard
Plugin URI: https://ogrodutit.com/wp-plugins/ogd-login-guard
Description: Slow down password guessing with per-address login limits and a lockout, and keep a record of every sign-in attempt.
Version: 1.0.4
Author: Ogrodut IT
Author URI: https://ogrodutit.com
Copyright (c) 2026 Ogrodut IT
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: ogd-login-guard
Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit;
}

define('OGD_LOGIN_GUARD_VERSION', '1.0.4');
define('OGD_LOGIN_GUARD_PATH', plugin_dir_path(__FILE__));
define('OGD_LOGIN_GUARD_URL', plugin_dir_url(__FILE__));

require_once OGD_LOGIN_GUARD_PATH . 'includes/class-ogd-login-guard-logger.php';
require_once OGD_LOGIN_GUARD_PATH . 'includes/class-ogd-login-guard-core.php';
require_once OGD_LOGIN_GUARD_PATH . 'includes/class-ogd-login-guard-admin.php';

register_activation_hook(__FILE__, array('OGD_Login_Guard_Logger', 'install'));

add_action('plugins_loaded', 'ogd_login_guard_bootstrap');

function ogd_login_guard_bootstrap()
{
    OGD_Login_Guard_Core::init();
    OGD_Login_Guard_Admin::init();
}

function ogd_login_guard_settings()
{
    $defaults = array(
        'max_attempts' => 5,
        'lockout_minutes' => 30,
    );
    $saved = get_option('ogd_login_guard_settings', array());
    if (!is_array($saved)) {
        $saved = array();
    }
    return array_merge($defaults, $saved);
}
