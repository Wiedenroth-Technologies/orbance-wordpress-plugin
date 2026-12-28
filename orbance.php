<?php
/**
 * Plugin Name:       Orbance
 * Plugin URI:        https://orbance.com
 * Description:       Sell tickets and take registrations on your WordPress site. Start for free.
 * Version:           1.0.8
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Wiedenroth Technologies GmbH
 * Author URI:        https://wiedenroth.tech
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       orbance
 * Domain Path:       /languages
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ORBANCE_VERSION', '1.0.8');
define('ORBANCE_FILE', __FILE__);
define('ORBANCE_DIR', plugin_dir_path(__FILE__));
define('ORBANCE_URL', plugin_dir_url(__FILE__));

// Standard-Host der Orbance-App (Connect/Exchange/Events-API). Per wp-config überschreibbar.
if (!defined('ORBANCE_API_BASE')) {
    define('ORBANCE_API_BASE', 'https://app.orbance.com');
}

// Optionaler Shop-Fallback, falls noch keine shop_base_url aus dem Connect-Flow vorliegt.
// Normalerweise liefert der Connect-Exchange die korrekte Shop-URL (inkl. Custom-Domain).
if (!defined('ORBANCE_SHOP_BASE_FALLBACK')) {
    define('ORBANCE_SHOP_BASE_FALLBACK', '');
}

// Optional: Shop-Domain für Plugin-Requests (Subdomain *.shop.orbance.com).
if (!defined('ORBANCE_SHOP_DOMAIN')) {
    define('ORBANCE_SHOP_DOMAIN', 'shop.orbance.com');
}

if (!class_exists('Orbance_Wt_Admin_Ui')) {
    require_once ORBANCE_DIR . 'includes/class-wt-admin-ui.php';
}
require_once ORBANCE_DIR . 'includes/class-orbance-connect.php';
require_once ORBANCE_DIR . 'includes/class-orbance-embed.php';
require_once ORBANCE_DIR . 'includes/class-orbance-api.php';
require_once ORBANCE_DIR . 'includes/class-orbance-router.php';
require_once ORBANCE_DIR . 'includes/class-orbance-settings.php';
require_once ORBANCE_DIR . 'includes/class-orbance-shortcodes.php';
require_once ORBANCE_DIR . 'includes/class-orbance-admin-bar.php';
require_once ORBANCE_DIR . 'includes/class-orbance-plugin.php';
require_once ORBANCE_DIR . 'includes/class-orbance-event-filters.php';

/**
 * Bundled translations (languages/*.mo) when no directory language pack is present.
 * WordPress 4.6+ loads WordPress.org translations automatically.
 */
function orbance_load_textdomain() {
    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
    $domain = 'orbance';

    $candidates = array($locale);
    if (preg_match('/^([a-z]+_[A-Z]+)/', $locale, $match)) {
        $candidates[] = $match[1];
    }

    foreach (array_unique($candidates) as $try) {
        $mofile = ORBANCE_DIR . 'languages/' . $domain . '-' . $try . '.mo';
        if (is_readable($mofile)) {
            unload_textdomain($domain, true);
            load_textdomain($domain, $mofile);
            return;
        }
    }
}

/**
 * Bevorzugt die mitgelieferten Übersetzungen gegenüber unvollständigen Language Packs.
 *
 * @param string $mofile
 * @param string $domain
 * @return string
 */
function orbance_load_textdomain_mofile($mofile, $domain) {
    if ($domain !== 'orbance') {
        return $mofile;
    }

    $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
    $bundled = ORBANCE_DIR . 'languages/orbance-' . $locale . '.mo';
    if (is_readable($bundled)) {
        return $bundled;
    }

    if (preg_match('/^([a-z]+_[A-Z]+)/', $locale, $match)) {
        $fallback = ORBANCE_DIR . 'languages/orbance-' . $match[1] . '.mo';
        if (is_readable($fallback)) {
            return $fallback;
        }
    }

    return $mofile;
}

add_filter('load_textdomain_mofile', 'orbance_load_textdomain_mofile', 10, 2);
add_action('plugins_loaded', 'orbance_load_textdomain');

/** Bootstrap. */
function orbance() {
    return Orbance_Plugin::instance();
}

/** Rewrite-Rules bei Aktivierung neu schreiben. */
function orbance_activate() {
    orbance()->router()->register_rewrite_rules();
    flush_rewrite_rules();
}

/** Rewrite-Rules bei Deaktivierung zurücksetzen. */
function orbance_deactivate() {
    flush_rewrite_rules();
}

orbance();

register_activation_hook(__FILE__, 'orbance_activate');
register_deactivation_hook(__FILE__, 'orbance_deactivate');
