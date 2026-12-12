<?php

if (!defined('ABSPATH')) {
    exit;
}

class OGD_Login_Guard_Admin
{
    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'menu'));
        add_action('admin_init', array(__CLASS__, 'register'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue'));
        add_action('wp_ajax_ogd_login_guard_log', array(__CLASS__, 'ajax_log'));
        add_action('admin_post_ogd_login_guard_clear_log', array(__CLASS__, 'handle_clear_log'));
    }

    public static function menu()
    {
        add_menu_page(
            __('Login Guard', 'ogd-login-guard'),
            __('Login Guard', 'ogd-login-guard'),
            'manage_options',
            'ogd-login-guard',
            array(__CLASS__, 'settings_page'),
            'dashicons-shield'
        );
        add_submenu_page(
            'ogd-login-guard',
            __('Login Log', 'ogd-login-guard'),
            __('Login Log', 'ogd-login-guard'),
            'manage_options',
            'ogd-login-guard-log',
            array(__CLASS__, 'log_page')
        );
    }

    public static function register()
    {
        register_setting('ogd_login_guard_settings_group', 'ogd_login_guard_settings', array(__CLASS__, 'sanitize'));
    }

    public static function sanitize($input)
    {
        if (!is_array($input)) {
            add_settings_error('ogd_login_guard_settings', 'ogd_login_guard_invalid', __('The submitted settings were not valid, so the default values were saved: 5 allowed failed attempts and a 30-minute pause.', 'ogd-login-guard'), 'error');
            return array(
                'max_attempts' => 5,
                'lockout_minutes' => 30,
            );
        }
        if (!isset($input['max_attempts'])) {
            add_settings_error('ogd_login_guard_settings', 'ogd_login_guard_max_attempts', __('Allowed failed attempts was missing, so it was reset to 5.', 'ogd-login-guard'), 'error');
            $max_attempts = 5;
        } else {
            $max_attempts = max(1, absint($input['max_attempts']));
            $raw_max = trim((string) $input['max_attempts']);
            if ($raw_max === '' || !is_numeric($raw_max) || (int) $raw_max < 1) {
                add_settings_error('ogd_login_guard_settings', 'ogd_login_guard_max_attempts', sprintf(__('Allowed failed attempts must be a whole number of 1 or more. %d was saved instead.', 'ogd-login-guard'), $max_attempts), 'error');
            }
        }
        if (!isset($input['lockout_minutes'])) {
            add_settings_error('ogd_login_guard_settings', 'ogd_login_guard_lockout_minutes', __('Pause length was missing, so it was reset to 30 minutes.', 'ogd-login-guard'), 'error');
            $lockout_minutes = 30;
        } else {
            $lockout_minutes = max(1, absint($input['lockout_minutes']));
            $raw_lockout = trim((string) $input['lockout_minutes']);
            if ($raw_lockout === '' || !is_numeric($raw_lockout) || (int) $raw_lockout < 1) {
                add_settings_error('ogd_login_guard_settings', 'ogd_login_guard_lockout_minutes', sprintf(__('Pause length must be a whole number of 1 or more minutes. %d minutes was saved instead.', 'ogd-login-guard'), $lockout_minutes), 'error');
            }
        }
        return array(
            'max_attempts' => $max_attempts,
            'lockout_minutes' => $lockout_minutes,
        );
    }

    public static function handle_clear_log()
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to do this.', 'ogd-login-guard'));
        }
        check_admin_referer('ogd_login_guard_clear_log');
        $cleared = OGD_Login_Guard_Logger::clear();
        if ($cleared === false) {
            wp_safe_redirect(add_query_arg(array('page' => 'ogd-login-guard-log', 'ogd_login_guard_clear_failed' => '1'), admin_url('admin.php')));
            exit;
        }
        wp_safe_redirect(add_query_arg(array('page' => 'ogd-login-guard-log', 'ogd_login_guard_cleared' => '1'), admin_url('admin.php')));
        exit;
    }

    public static function settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = ogd_login_guard_settings();
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('OGD Login Guard', 'ogd-login-guard'); ?></h1>
            <?php settings_errors(); ?>
            <p><?php esc_html_e('Password guessing only works when a script can keep trying. Login Guard counts the misses from each address and pauses sign-in for that address once the limit is reached.', 'ogd-login-guard'); ?></p>
            <form method="post" action="options.php">
                <?php settings_fields('ogd_login_guard_settings_group'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ogd-lg-max"><?php esc_html_e('Allowed failed attempts', 'ogd-login-guard'); ?></label></th>
                        <td><input type="number" id="ogd-lg-max" class="small-text" name="ogd_login_guard_settings[max_attempts]" value="<?php echo esc_attr($s['max_attempts']); ?>" min="1" max="100">
                        <p class="description"><?php esc_html_e('How many failed sign-ins one address may make before it is paused.', 'ogd-login-guard'); ?></p></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ogd-lg-lockout"><?php esc_html_e('Pause length (minutes)', 'ogd-login-guard'); ?></label></th>
                        <td><input type="number" id="ogd-lg-lockout" class="small-text" name="ogd_login_guard_settings[lockout_minutes]" value="<?php echo esc_attr($s['lockout_minutes']); ?>" min="1" max="10080">
                        <p class="description"><?php esc_html_e('How long sign-in stays paused for that address once the limit is reached. A successful sign-in clears the counter for the address at any time.', 'ogd-login-guard'); ?></p></td>
                    </tr>
                </table>
                <?php submit_button(__('Save settings', 'ogd-login-guard')); ?>
            </form>
        </div>
        <?php
    }

    public static function enqueue($hook)
    {
        if (strpos($hook, 'ogd-login-guard-log') === false) {
            return;
        }
        wp_enqueue_script('ogd-login-guard-log', OGD_LOGIN_GUARD_URL . 'assets/js/admin-log.js', array(), OGD_LOGIN_GUARD_VERSION, true);
        wp_localize_script('ogd-login-guard-log', 'ogdLoginGuardLog', array(
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ogd_login_guard_log'),
        ));
    }

    public static function ajax_log()
    {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('You do not have permission to do this.', 'ogd-login-guard')));
        }
        check_ajax_referer('ogd_login_guard_log', 'nonce');
        $search = isset($_POST['search']) ? sanitize_text_field(wp_unslash($_POST['search'])) : '';
        $page = isset($_POST['paged']) ? max(1, absint($_POST['paged'])) : 1;
        wp_send_json_success(array('html' => self::render_log_results($search, $page)));
    }

    public static function render_log_results($search, $page)
    {
        $per_page = 15;
        $total = OGD_Login_Guard_Logger::count_entries($search);
        $entries = OGD_Login_Guard_Logger::get_entries($per_page, $page, $search);
        $total_pages = (int) ceil($total / $per_page);
        ob_start();
        if ($search !== '') :
            ?>
            <p><?php printf(esc_html__('%d entries found for "%s".', 'ogd-login-guard'), $total, esc_html($search)); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-login-guard-log')); ?>"><?php esc_html_e('Show all', 'ogd-login-guard'); ?></a></p>
            <?php
        endif;
        if ($entries) :
            ?>
            <table class="widefat striped">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Date & time', 'ogd-login-guard'); ?></th>
                        <th><?php esc_html_e('Username', 'ogd-login-guard'); ?></th>
                        <th><?php esc_html_e('IP address', 'ogd-login-guard'); ?></th>
                        <th><?php esc_html_e('Result', 'ogd-login-guard'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $entry) : ?>
                        <tr>
                            <td><?php echo esc_html($entry->created_at); ?></td>
                            <td><?php echo esc_html($entry->username); ?></td>
                            <td><?php echo esc_html($entry->ip_address); ?></td>
                            <td><?php echo $entry->result === 'success' ? esc_html__('Signed in', 'ogd-login-guard') : esc_html__('Failed', 'ogd-login-guard'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($total_pages > 1) : ?>
                <div class="tablenav"><div class="tablenav-pages">
                    <?php
                    $base_args = array('page' => 'ogd-login-guard-log', 'paged' => '%#%');
                    if ($search !== '') {
                        $base_args['ogd_login_guard_search'] = $search;
                    }
                    echo paginate_links(array(
                        'base' => add_query_arg($base_args, admin_url('admin.php')),
                        'format' => '',
                        'current' => $page,
                        'total' => $total_pages,
                    ));
                    ?>
                </div></div>
            <?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" onsubmit="return confirm('<?php echo esc_js(__('Clear the whole login log? This cannot be undone.', 'ogd-login-guard')); ?>');">
                <input type="hidden" name="action" value="ogd_login_guard_clear_log">
                <?php wp_nonce_field('ogd_login_guard_clear_log'); ?>
                <?php submit_button(__('Clear log', 'ogd-login-guard'), 'delete'); ?>
            </form>
            <?php
        else :
            if ($search !== '') :
                ?>
                <p><?php printf(esc_html__('No entries match "%s".', 'ogd-login-guard'), esc_html($search)); ?> <a href="<?php echo esc_url(admin_url('admin.php?page=ogd-login-guard-log')); ?>"><?php esc_html_e('Show all', 'ogd-login-guard'); ?></a></p>
                <?php
            else :
                ?>
                <p><?php esc_html_e('No sign-in attempts have been recorded yet.', 'ogd-login-guard'); ?></p>
                <?php
            endif;
        endif;
        return ob_get_clean();
    }

    public static function log_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $page = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $search = isset($_GET['ogd_login_guard_search']) ? sanitize_text_field(wp_unslash($_GET['ogd_login_guard_search'])) : '';
        ?>
        <div class="wrap">
            <h1><?php esc_html_e('Login Log', 'ogd-login-guard'); ?></h1>
            <p><?php esc_html_e('Every sign-in attempt on this site, newest first: who tried, from which address, and how it ended.', 'ogd-login-guard'); ?></p>
            <?php if (isset($_GET['ogd_login_guard_cleared'])) : ?>
                <div class="notice notice-success is-dismissible"><p><?php esc_html_e('The login log has been cleared.', 'ogd-login-guard'); ?></p></div>
            <?php endif; ?>
            <?php if (isset($_GET['ogd_login_guard_clear_failed'])) : ?>
                <div class="notice notice-error is-dismissible"><p><?php esc_html_e('The login log could not be cleared. The database did not delete the entries, so nothing was cleared.', 'ogd-login-guard'); ?></p></div>
            <?php endif; ?>
            <form id="ogd-login-guard-log-search" method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
                <input type="hidden" name="page" value="ogd-login-guard-log">
                <p class="search-box">
                    <label class="screen-reader-text" for="ogd-login-guard-search-input"><?php esc_html_e('Search by username or IP address', 'ogd-login-guard'); ?></label>
                    <input type="search" id="ogd-login-guard-search-input" name="ogd_login_guard_search" value="<?php echo esc_attr($search); ?>">
                    <?php submit_button(__('Search', 'ogd-login-guard'), 'secondary', '', false); ?>
                </p>
            </form>
            <div id="ogd-login-guard-log-results">
                <?php echo self::render_log_results($search, $page); ?>
            </div>
        </div>
        <?php
    }
}
