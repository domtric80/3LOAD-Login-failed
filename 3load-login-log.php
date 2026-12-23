<?php
/*
Plugin Name: 3load Login Log
Plugin URI: https://github.com/domtric80/3LOAD-Login-failed
Description: Writes failed WordPress logins (login page and XML-RPC) to the web server error log, ready for fail2ban, grok or a SIEM. It does not change the site, the database or the login.
Version: 0.2.1
Author: 3Load
Author URI: https://3load.com
License: GPL-3.0
License URI: https://www.gnu.org/licenses/gpl-3.0.html
*/

/*
 * Copy to wp-content/mu-plugins/. To disable it, delete it.
 *
 * Deliberately old syntax (PHP 5.2): no namespaces, closures, [] or types.
 *
 * PHP hands the message to the web server, which adds date, level and
 * [client IP]. Fields use ModSecurity's [key "value"] form:
 *
 *   3load-wp: Login failed. [channel "wp-login"] [user "admin"]
 *   [hostname "www.example.com"] [uri "/wp-login.php"]
 *
 * https://3load.com | https://cyberwarriors.it
 * Powered by https://solosoluzioni.it
 */

if (!defined('ABSPATH')) {
    return;
}

if (!function_exists('treload_login_log_failed')) {

    function treload_login_log_clean($value, $max)
    {
        if (!is_string($value)) {
            return '-';
        }
        // Printable ASCII only, without " ' [ ] \ : nobody can forge a
        // field or a line.
        $value = preg_replace('/[^\x20-\x7E]|["\'\[\]\\\\]/', '?', substr($value, 0, $max));
        return ($value === null || $value === '') ? '-' : $value;
    }

    function treload_login_log_failed($username = '')
    {
        if (PHP_SAPI === 'cli' || !function_exists('error_log')) {
            return;
        }

        $script = isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '';
        // With a renamed login page (e.g. All In One WP Security) the script
        // is index.php, but WordPress still sets $pagenow = wp-login.php.
        $page = isset($GLOBALS['pagenow']) ? $GLOBALS['pagenow'] : '';
        if (defined('XMLRPC_REQUEST') && XMLRPC_REQUEST) {
            $channel = 'xmlrpc';
        } elseif (defined('REST_REQUEST') && REST_REQUEST) {
            $channel = 'rest';
        } elseif ($page === 'wp-login.php' || (is_string($script) && basename($script) === 'wp-login.php')) {
            $channel = 'wp-login';
        } else {
            $channel = 'other';
        }

        // The domain comes from the site settings, not from the Host header.
        $host = @parse_url(get_option('home'), PHP_URL_HOST);

        $message = '3load-wp: Login failed.'
            . ' [channel "' . $channel . '"]'
            . ' [user "' . treload_login_log_clean($username, 60) . '"]'
            . ' [hostname "' . treload_login_log_clean($host, 200) . '"]'
            . ' [uri "' . treload_login_log_clean($script, 200) . '"]';

        // Type 4: straight to the web server, ignoring the error_log directive.
        @error_log($message, 4);
    }

    add_action('wp_login_failed', 'treload_login_log_failed', 10, 1);
}
