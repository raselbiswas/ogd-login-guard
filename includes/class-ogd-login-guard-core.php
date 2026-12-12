<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Login_Guard_Core
{
    public static function init()
    {
        add_filter('authenticate', array(__CLASS__, 'check_lockout'), 999, 3);
        add_action('wp_login_failed', array(__CLASS__, 'on_failure'));
        add_action('wp_login', array(__CLASS__, 'on_success'), 10, 2);
    }

    private static function ip()
    {
        if (empty($_SERVER['REMOTE_ADDR'])) {
            return '';
        }
        return sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']));
    }

    private static function key($ip)
    {
        return 'ogd_lg_' . md5($ip);
    }

    private static function state($ip)
    {
        $state = get_transient(self::key($ip));
        if (!is_array($state)) {
            $state = array('count' => 0, 'lock_until' => 0);
        }
        return $state;
    }

    private static function locked_seconds($ip)
    {
        $state = self::state($ip);
        if (!empty($state['lock_until']) && (int) $state['lock_until'] > time()) {
            return (int) $state['lock_until'] - time();
        }
        return 0;
    }

    public static function check_lockout($user, $username, $password)
    {
        if ($username === null || $username === '') {
            return $user;
        }
        $ip = self::ip();
        if (!$ip) {
            return $user;
        }
        $seconds = self::locked_seconds($ip);
        if ($seconds > 0) {
            $minutes = (int) ceil($seconds / 60);
            return new WP_Error(
                'ogd_login_guard_locked',
                sprintf(
                    __('Too many failed sign-in attempts from this address. Sign-in is paused for now; please try again in %d minutes.', 'ogd-login-guard'),
                    $minutes
                )
            );
        }
        return $user;
    }

    public static function on_failure($username)
    {
        $ip = self::ip();
        OGD_Login_Guard_Logger::add($username, $ip, 'failure');
        if (!$ip) {
            return;
        }
        if (self::locked_seconds($ip) > 0) {
            return;
        }
        $settings = ogd_login_guard_settings();
        $max = max(1, (int) $settings['max_attempts']);
        $lockout = max(1, (int) $settings['lockout_minutes']);
        $state = self::state($ip);
        $state['count'] = (int) $state['count'] + 1;
        if ($state['count'] >= $max) {
            $state['lock_until'] = time() + $lockout * MINUTE_IN_SECONDS;
        }
        set_transient(self::key($ip), $state, $lockout * MINUTE_IN_SECONDS);
    }

    public static function on_success($user_login, $user)
    {
        $ip = self::ip();
        OGD_Login_Guard_Logger::add($user_login, $ip, 'success');
        if ($ip) {
            delete_transient(self::key($ip));
        }
    }
}
