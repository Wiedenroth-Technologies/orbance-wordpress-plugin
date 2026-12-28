<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Zentrale Plugin-Klasse (Singleton). Verdrahtet alle Teilkomponenten.
 */
class Orbance_Plugin {

    const OPTION_KEY = 'orbance_settings';

    /** @var Orbance_Plugin|null */
    private static $instance = null;

    /** @var Orbance_Connect */
    private $connect;

    /** @var Orbance_Router */
    private $router;

    /** @var Orbance_Embed */
    private $embed;

    /** @var Orbance_Api */
    private $api;

    /** @var Orbance_Settings */
    private $settings;

    /** @var Orbance_Shortcodes */
    private $shortcodes;

    /** @var Orbance_Admin_Bar */
    private $admin_bar;

    public static function instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct() {
        $this->connect  = new Orbance_Connect($this);
        $this->embed    = new Orbance_Embed($this);
        $this->api      = new Orbance_Api($this);
        $this->router     = new Orbance_Router($this);
        $this->settings   = new Orbance_Settings($this);
        $this->shortcodes = new Orbance_Shortcodes($this);
        $this->admin_bar  = new Orbance_Admin_Bar($this);

        $this->connect->register_hooks();
        $this->api->register_hooks();
        $this->router->register_hooks();
        $this->settings->register_hooks();
        $this->shortcodes->register_hooks();
        $this->admin_bar->register_hooks();
    }

    /** Liefert die gespeicherten Einstellungen als Array (mit Defaults). */
    public function get_settings() {
        $defaults = array(
            'token'               => '',
            'provider_id'         => '',
            'provider_short_name' => '',
            'provider_name'       => '',
            'organization_id'     => '',
            'shop_base_url'       => '',
            'embed_theme'         => 'system',
            'embed_locale'        => '',
            'booking_presentation' => 'overlay',
            'booking_page_show_header' => '1',
            'events_primary_color'   => '',
            'events_secondary_color' => '',
            'event_hero_height'      => '320',
            'event_hero_align'       => 'left',
            'events_date_format'     => 'de',
            'catalog_text_source'    => 'description',
            'catalog_text_max_chars' => 160,
            'events_custom_css'      => '',
            'events_font_sizes_override' => '0',
            'events_fs_list_title'   => '',
            'events_fs_list_card'    => '',
            'events_fs_detail_title' => '',
            'events_fs_detail_section' => '',
            'events_fs_detail_desc_h2' => '',
            'events_fs_detail_desc_h3' => '',
            'legacy_form_card_bg'      => '',
            'legacy_form_page_bg'      => '',
            'legacy_form_text_color'   => '',
            'legacy_form_button_text'  => '',
            'legacy_form_border_radius' => '',
            'dev_mode'               => '0',
            'dev_api_base'           => '',
            'dev_shop_base'          => '',
        );

        $stored = get_option(self::OPTION_KEY, null);

        // Migrate settings from pre-rename option key (orbance-tickets → orbance).
        if ($stored === null || $stored === false) {
            $legacy = get_option('orbance_tickets_settings', null);

            if (is_array($legacy)) {
                update_option(self::OPTION_KEY, $legacy);
                delete_option('orbance_tickets_settings');
                $stored = $legacy;
            } else {
                $stored = array();
            }
        }

        if (!is_array($stored)) {
            $stored = array();
        }

        return array_merge($defaults, $stored);
    }

    /** Liest einen einzelnen Einstellungswert. */
    public function get_setting($key, $default = '') {
        $settings = $this->get_settings();

        return isset($settings[$key]) ? $settings[$key] : $default;
    }

    /** Speichert (teilweise) Einstellungen. */
    public function update_settings(array $values) {
        $settings = array_merge($this->get_settings(), $values);
        update_option(self::OPTION_KEY, $settings);
    }

    /** Admin-URL einer Orbance-Plugin-Seite. */
    public function get_admin_page_url($page = 'orbance', array $query_args = array()) {
        $allowed = array(
            'orbance',
            'orbance-settings',
            'orbance-privacy',
        );

        if (!in_array($page, $allowed, true)) {
            $page = 'orbance';
        }

        $url = admin_url('admin.php?page=' . $page);

        if (!empty($query_args)) {
            $url = add_query_arg($query_args, $url);
        }

        return $url;
    }

    /** Admin-URL der Orbance-Übersicht (Standard nach Connect). */
    public function get_overview_admin_url(array $query_args = array()) {
        return $this->get_admin_page_url('orbance', $query_args);
    }

    /** Admin-URL der Plugin-Einstellungen. */
    public function get_settings_admin_url(array $query_args = array()) {
        return $this->get_admin_page_url('orbance-settings', $query_args);
    }

    /** Admin-URL der Datenschutz-Vorlage. */
    public function get_privacy_admin_url(array $query_args = array()) {
        return $this->get_admin_page_url('orbance-privacy', $query_args);
    }

    /** True, wenn ein Plugin-Token gespeichert ist. */
    public function is_connected() {
        return $this->get_setting('token') !== '';
    }

    /** Entwicklungsmodus aktiv (Admin-Einstellung). wp-config-Konstanten haben Vorrang. */
    public function is_dev_mode_active() {
        return $this->get_setting('dev_mode') === '1';
    }

    /** True, wenn Shop-URL per wp-config überschrieben ist. */
    public function is_shop_base_forced_by_config() {
        return defined('ORBANCE_SHOP_BASE_FALLBACK') && ORBANCE_SHOP_BASE_FALLBACK !== '';
    }

    /** True, wenn API-URL per wp-config überschrieben ist (Konstante vor Plugin-Load gesetzt). */
    public function is_api_base_forced_by_config() {
        return defined('ORBANCE_API_BASE') && ORBANCE_API_BASE !== 'https://app.orbance.com';
    }

    /** Basis-URL der Orbance-App (Connect/Exchange/Events-API). */
    public function get_api_base() {
        if (!$this->is_api_base_forced_by_config() && $this->is_dev_mode_active()) {
            $dev_url = trim($this->get_setting('dev_api_base'));

            if ($dev_url !== '') {
                return rtrim($dev_url, '/');
            }
        }

        return rtrim(ORBANCE_API_BASE, '/');
    }

    /**
     * Apex-Domain des Ticket-Shops (ohne Provider-Subdomain).
     * Folgt der App-URL: beta.app.orbance.com → beta.shop.orbance.com.
     *
     * @return string
     */
    public function get_shop_domain() {
        $configured = defined('ORBANCE_SHOP_DOMAIN')
            ? ltrim((string) ORBANCE_SHOP_DOMAIN, '.')
            : 'shop.orbance.com';

        if ($configured === '') {
            $configured = 'shop.orbance.com';
        }

        $api_host = wp_parse_url($this->get_api_base(), PHP_URL_HOST);

        if (!is_string($api_host) || $api_host === '') {
            return $configured;
        }

        $api_host = strtolower($api_host);

        if (
            $configured === 'shop.orbance.com'
            && ($api_host === 'beta.app.orbance.com' || substr($api_host, -20) === '.beta.app.orbance.com')
        ) {
            return 'beta.shop.orbance.com';
        }

        return $configured;
    }

    /**
     * Basis-URL des Ticket-Shops für Public API v1, iframes und Booking.
     * Immer Subdomain (*.shop.orbance.com), nie Custom-Domain – außer Dev/wp-config.
     */
    public function get_shop_base_url() {
        if ($this->is_shop_base_forced_by_config()) {
            return rtrim(ORBANCE_SHOP_BASE_FALLBACK, '/');
        }

        $short_name = $this->sanitize_orbance_slug($this->get_setting('provider_short_name'));

        if ($this->is_dev_mode_active()) {
            $dev_url = trim($this->get_setting('dev_shop_base'));

            if ($dev_url !== '') {
                $dev_url  = rtrim($dev_url, '/');
                $dev_host = wp_parse_url($dev_url, PHP_URL_HOST);

                if (
                    $short_name !== ''
                    && is_string($dev_host)
                    && in_array(strtolower($dev_host), array('beta.shop.orbance.com', 'shop.orbance.com'), true)
                ) {
                    return 'https://' . $short_name . '.' . strtolower($dev_host);
                }

                return $dev_url;
            }
        }

        if ($short_name !== '') {
            return 'https://' . $short_name . '.' . $this->get_shop_domain();
        }

        return rtrim($this->get_setting('shop_base_url'), '/');
    }

    /**
     * Shop-Subdomain oder Event-Slug aus Orbance.
     *
     * Nicht sanitize_title() verwenden: WordPress zieht aufeinanderfolgende Bindestriche
     * zusammen (suchterkrankungen--kopie → suchterkrankungen-kopie) und bricht
     * damit Detail-Lookup und Shop-Subdomains.
     *
     * @param string $value
     * @return string
     */
    public function sanitize_orbance_slug($value) {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9-]/', '', $value);

        return is_string($value) ? $value : '';
    }

    /**
     * @param string $value Provider-short_name aus Connect.
     * @return string
     */
    public function sanitize_shop_subdomain($value) {
        return $this->sanitize_orbance_slug($value);
    }

    /**
     * @param string $value Event-Slug aus API, Shortcode oder URL.
     * @return string
     */
    public function sanitize_event_slug($value) {
        return $this->sanitize_orbance_slug($value);
    }

    /**
     * Gespeicherte URL aus dem Connect-Flow (kann Custom-Domain sein, nur Anzeige).
     */
    public function get_connected_shop_base_url() {
        return rtrim($this->get_setting('shop_base_url'), '/');
    }

    public function connect() {
        return $this->connect;
    }

    public function router() {
        return $this->router;
    }

    public function embed() {
        return $this->embed;
    }

    public function api() {
        return $this->api;
    }

    /**
     * True, wenn der verbundene Shop mindestens ein v1-/Legacy-Event hat.
     *
     * @return bool
     */
    public function shop_has_v1_events() {
        if (!$this->is_connected() || $this->get_shop_base_url() === '') {
            return false;
        }

        $cache_key = 'orbance_has_legacy_events_' . md5(
            (string) $this->get_setting('token')
            . '|'
            . $this->get_shop_base_url()
        );
        $cached = get_transient($cache_key);

        if ($cached === '1') {
            return true;
        }

        if ($cached === '0') {
            return false;
        }

        $has    = false;
        $page   = $this->api()->get_events('list', 1, 0);

        if (is_array($page) && array_key_exists('has_legacy_events', $page)) {
            $has = !empty($page['has_legacy_events']);
        } elseif (is_array($page) && !empty($page['events']) && is_array($page['events'])) {
            foreach ($page['events'] as $event) {
                if (is_array($event) && !$this->event_uses_v2_booking($event)) {
                    $has = true;
                    break;
                }
            }
        }

        set_transient($cache_key, $has ? '1' : '0', 2 * MINUTE_IN_SECONDS);

        return $has;
    }

    /**
     * Platzhalter/Fallbacks für v1-Formular-URL-Styles (nicht gespeichert).
     *
     * @return array<string, string>
     */
    public function get_legacy_form_style_defaults() {
        return array(
            'legacy_form_card_bg'        => '#ffffff',
            'legacy_form_page_bg'        => '#ffffff',
            'legacy_form_text_color'     => '#333333',
            'legacy_form_button_text'    => '#ffffff',
            'legacy_form_border_radius'  => '8',
        );
    }

    /**
     * Query-Parameter für `/external/event/…` (v1-iframe).
     * Primärfarbe bleibt button_bg; die übrigen Werte kommen aus Legacy-Einstellungen.
     *
     * @return array<string, string>
     */
    public function get_v1_form_style_query_args() {
        $settings = $this->get_settings();
        $args     = array();

        $primary = isset($settings['events_primary_color']) ? trim((string) $settings['events_primary_color']) : '';

        if ($primary !== '') {
            $args['button_bg'] = $primary;
        }

        $map = array(
            'legacy_form_page_bg'        => 'page_bg',
            'legacy_form_card_bg'        => 'card_bg',
            'legacy_form_text_color'     => 'text_color',
            'legacy_form_button_text'    => 'button_text',
            'legacy_form_border_radius'  => 'border_radius',
        );

        foreach ($map as $key => $param) {
            $value = isset($settings[$key]) ? trim((string) $settings[$key]) : '';

            if ($value !== '') {
                $args[$param] = $value;
            }
        }

        return $args;
    }

    /**
     * Darstellung des Buchungsformulars auf WordPress-Seiten.
     *
     * overlay = Modal auf Event-Detail und Shortcode
     * iframe  = eigene Seite /event/{slug}/booking (die Buchungs-URL lädt immer das Formular)
     *
     * @param string|null $override overlay|iframe oder null für Plugin-Einstellung.
     * @return string overlay|iframe
     */
    public function get_booking_presentation($override = null) {
        if ($override !== null) {
            $override = sanitize_key($override);

            if ($override === 'iframe' || $override === 'overlay') {
                return $override;
            }
        }

        $setting = sanitize_key($this->get_setting('booking_presentation', 'overlay'));

        return $setting === 'iframe' ? 'iframe' : 'overlay';
    }

    /**
     * @param string|null $override
     * @return bool
     */
    public function uses_booking_overlay_presentation($override = null) {
        return $this->get_booking_presentation($override) === 'overlay';
    }

    /**
     * Event-Header (Banner + Titel) auf der eigenen Buchungsseite (/event/{slug}/booking).
     *
     * @return bool
     */
    public function booking_page_shows_header() {
        return $this->get_setting('booking_page_show_header', '1') === '1';
    }

    /**
     * Buchungsmodus aus der Public API (booking_mode, Fallback wordpress_booking_mode).
     *
     * @param array $event Event aus der Public API.
     * @return string overlay|embed|external_tab
     */
    public function event_wordpress_booking_mode(array $event) {
        $mode = '';

        if (isset($event['booking_mode'])) {
            $mode = trim((string) $event['booking_mode']);
        } elseif (isset($event['wordpress_booking_mode'])) {
            $mode = trim((string) $event['wordpress_booking_mode']);
        }

        if ($mode === '') {
            $mode = 'overlay';
        }

        if ($mode === 'embed') {
            return 'embed';
        }

        if ($mode === 'external_tab') {
            return 'overlay';
        }

        return 'overlay';
    }

    /**
     * True, wenn die Buchung als Top-Level-Overlay (Modal) geöffnet wird.
     *
     * @param array $event Event aus der Plugin-API.
     * @return bool
     */
    public function event_uses_wordpress_overlay_booking(array $event) {
        if (!$this->event_uses_ticket_shop_booking($event)) {
            return false;
        }

        return $this->uses_booking_overlay_presentation();
    }

    /**
     * True, wenn die Buchung auf der Buchungsseite als Vollseiten-iframe eingebettet wird.
     *
     * @param array $event Event aus der Plugin-API.
     * @return bool
     */
    public function event_uses_wordpress_iframe_booking_page(array $event) {
        if (!$this->event_uses_ticket_shop_booking($event)) {
            return false;
        }

        return !$this->uses_booking_overlay_presentation();
    }

    /**
     * True, wenn die Buchung auf der WordPress-Seite per inline iframe eingebettet wird.
     *
     * @param array $event Event aus der Plugin-API.
     * @return bool
     */
    public function event_uses_wordpress_embed_booking(array $event) {
        if (!$this->event_uses_ticket_shop_booking($event)) {
            return false;
        }

        return $this->event_wordpress_booking_mode($event) === 'embed';
    }

    /**
     * iframe-URL für den Buchungsflow.
     * v2: Ticket-Shop (embed=1). v1: direkt Haupt-App `/external/event/…` — kein iframe im iframe.
     *
     * @param string $slug
     * @param string $parent_url
     * @param array  $overrides Embed-Parameter (theme, locale, header, …).
     * @param string $session_id
     * @param array  $event Event aus der Plugin-API (für v1/v2-Unterscheidung).
     * @return string
     */
    public function build_booking_iframe_url($slug, $parent_url, array $overrides = array(), $session_id = '', array $event = array()) {
        $slug = $this->sanitize_event_slug($slug);

        if ($slug === '') {
            return '';
        }

        $session_id = sanitize_text_field($session_id);

        if ($event !== array() && !$this->event_uses_v2_booking($event)) {
            return $this->build_v1_external_iframe_url($slug, $parent_url, $session_id, $event);
        }

        $params = array_merge(
            array(
                'header'     => '0',
                'nav'        => '0',
                'footer'     => '0',
                'parent_url' => $parent_url,
            ),
            $overrides
        );

        $url = $this->embed()->booking_url($slug, $params);

        if ($session_id !== '' && $url !== '') {
            $url = add_query_arg('session', rawurlencode($session_id), $url);
        }

        return $url;
    }

    /**
     * v1-Formular auf der Haupt-App, ohne Ticket-Shop-Zwischeniframe.
     *
     * @param string $slug
     * @param string $parent_url
     * @param string $session_id
     * @param array  $event
     * @return string
     */
    public function build_v1_external_iframe_url($slug, $parent_url, $session_id, array $event) {
        $url = '';

        if (!empty($event['legacy_booking_url'])) {
            $url = trim((string) $event['legacy_booking_url']);
        }

        if ($url === '') {
            $url = rtrim($this->get_api_base(), '/') . '/external/event/' . rawurlencode($slug);
        }

        $args = array(
            'legal_links' => '0',
        );

        $parent_url = trim((string) $parent_url);

        if ($parent_url !== '') {
            $args['parent_url'] = $parent_url;
        }

        if ($session_id !== '') {
            $args['session'] = $session_id;
        }

        $args = array_merge($args, $this->get_v1_form_style_query_args());

        return add_query_arg(array_map('rawurlencode', $args), $url);
    }

    /**
     * True, wenn die iframe-URL das v1-Formular der Haupt-App lädt.
     *
     * @param string $iframe_url
     * @return bool
     */
    public function is_v1_booking_iframe_url($iframe_url) {
        $url = (string) $iframe_url;

        return $url !== '' && strpos($url, '/external/event/') !== false;
    }

    /**
     * CSS/JS für das Booking-Overlay. Wird nur einmal pro Request geladen.
     *
     * @param array $config Konfiguration für OrbanceBookingOverlay (JS).
     */
    public function enqueue_booking_overlay_assets(array $config) {
        static $enqueued = false;

        if ($enqueued) {
            return;
        }

        $iframe_url = isset($config['iframeUrl']) ? (string) $config['iframeUrl'] : '';
        $this->enqueue_booking_embed_assets($iframe_url);

        wp_enqueue_style(
            'orbance-booking-overlay',
            ORBANCE_URL . 'assets/css/booking-overlay.css',
            array('orbance-embed'),
            ORBANCE_VERSION
        );

        $script_deps = array();

        if (wp_script_is('orbance-embed-runtime', 'enqueued')) {
            $script_deps[] = 'orbance-embed-runtime';
        } elseif (wp_script_is('orbance-iframe-resize', 'enqueued')) {
            $script_deps[] = 'orbance-iframe-resize';
        }

        wp_enqueue_script(
            'orbance-booking-overlay',
            ORBANCE_URL . 'assets/js/booking-overlay.js',
            $script_deps,
            ORBANCE_VERSION,
            true
        );

        $localized = array_merge(
            array(
                'allowedOrigin'     => $this->resolve_shop_origin($iframe_url),
                'defaultTitle'      => __('Booking', 'orbance'),
                'confirmationTitle' => __('Booking complete', 'orbance'),
                'closeLabel'        => __('Close', 'orbance'),
                'loadingLabel'      => __('Loading…', 'orbance'),
                'autoOpen'          => false,
                'iframeUrl'         => '',
                'title'             => '',
            ),
            $config
        );

        wp_localize_script('orbance-booking-overlay', 'OrbanceBookingOverlay', $localized);

        $enqueued = true;
    }

    /**
     * CSS/JS für den Kategorie-Katalog-Shortcode. Einmal pro Request.
     */
    public function enqueue_catalog_assets() {
        static $enqueued = false;

        if ($enqueued) {
            return;
        }

        $enqueued = true;

        wp_enqueue_style(
            'orbance-catalog',
            ORBANCE_URL . 'assets/css/catalog.css',
            array(),
            ORBANCE_VERSION
        );

        $this->enqueue_front_custom_styles('orbance-catalog');

        wp_enqueue_script(
            'orbance-catalog',
            ORBANCE_URL . 'assets/js/catalog.js',
            array(),
            ORBANCE_VERSION,
            true
        );

        wp_localize_script(
            'orbance-catalog',
            'OrbanceCatalog',
            array(
                'i18n' => array(
                    'noMatch'       => __('No events match these filters.', 'orbance'),
                    /* translators: %d: number of matching events */
                    'resultsOne'    => __('1 event found.', 'orbance'),
                    /* translators: %d: number of matching events */
                    'resultsMany'   => __('%d events found.', 'orbance'),
                ),
            )
        );
    }

    /**
     * Origin (Schema + Host) einer Shop-URL für postMessage-Checks.
     *
     * @param string $url
     * @return string
     */
    public function resolve_shop_origin($url = '') {
        if ($url === '') {
            $url = $this->get_shop_base_url();
        }

        $parsed = wp_parse_url($url);
        $shop_origin = '';

        if (!empty($parsed['scheme']) && !empty($parsed['host'])) {
            $shop_origin = $parsed['scheme'] . '://' . $parsed['host'];
        } else {
            $base = $this->get_shop_base_url();
            $scheme = wp_parse_url($base, PHP_URL_SCHEME);
            $host   = wp_parse_url($base, PHP_URL_HOST);

            if ($scheme && $host) {
                $shop_origin = $scheme . '://' . $host;
            }
        }

        return $shop_origin;
    }

    /**
     * Ticket-Shop-Checkout-URL (Custom Domain bevorzugt, ohne embed=1).
     *
     * @param array  $event
     * @param string $slug
     * @return string
     */
    public function get_ticket_shop_checkout_url(array $event, $slug = '') {
        if (!empty($event['ticket_shop_checkout_url'])) {
            return trim((string) $event['ticket_shop_checkout_url']);
        }

        $slug = $slug !== ''
            ? $this->sanitize_event_slug($slug)
            : $this->sanitize_event_slug(isset($event['slug']) ? $event['slug'] : '');

        if ($slug === '') {
            return '';
        }

        $base = $this->get_shop_base_url();

        if ($base === '') {
            return '';
        }

        return rtrim($base, '/') . '/event/' . rawurlencode($slug) . '/booking';
    }

    /**
     * True, wenn die Buchung über den Ticket-Shop läuft.
     *
     * @param array $event Event aus der Plugin-API.
     * @return bool
     */
    public function event_uses_ticket_shop_booking(array $event) {
        if ($this->get_shop_base_url() === '' && !$this->is_connected()) {
            return false;
        }

        if (isset($event['render_mode'])) {
            $mode = (string) $event['render_mode'];

            if ($mode === 'native' || $mode === 'legacy') {
                return true;
            }

            if ($mode === 'iframe') {
                return false;
            }
        }

        if (isset($event['form_template_flow_version'])) {
            $flow = trim((string) $event['form_template_flow_version']);

            if ($flow !== '') {
                return true;
            }
        }

        if (!empty($event['legacy_booking_url'])) {
            return false;
        }

        return true;
    }

    /**
     * True, wenn das native Ticket-Shop-Buchungsformular genutzt wird.
     *
     * @param array $event Event aus der Plugin-API.
     * @return bool
     */
    public function event_uses_v2_booking(array $event) {
        if (isset($event['render_mode'])) {
            $mode = (string) $event['render_mode'];

            if ($mode === 'legacy' || $mode === 'iframe') {
                return false;
            }

            if ($mode === 'native') {
                return true;
            }
        }

        if (isset($event['form_template_flow_version'])) {
            $flow = trim((string) $event['form_template_flow_version']);

            if ($flow !== '') {
                return $flow === '2.0';
            }
        }

        if (!empty($event['legacy_booking_url'])) {
            return false;
        }

        return true;
    }

    /**
     * Externe Buchungs-URL für Events ohne Ticket-Shop-Anbindung.
     *
     * @param string $slug
     * @param array  $event
     * @param string $session_id
     * @return string
     */
    public function get_legacy_booking_url($slug, array $event, $session_id = '') {
        $legacy_url = isset($event['legacy_booking_url']) ? trim((string) $event['legacy_booking_url']) : '';

        if ($legacy_url === '' && isset($event['iframe_url'])) {
            $legacy_url = trim((string) $event['iframe_url']);
        }

        if ($legacy_url === '' && !empty($event['provider']['short_name'])) {
            $legacy_url = rtrim($this->get_api_base(), '/')
                . '/shop/'
                . rawurlencode($event['provider']['short_name'])
                . '/event/'
                . rawurlencode($slug);
        }

        $session_id = sanitize_text_field($session_id);

        if ($session_id !== '' && $legacy_url !== '') {
            $legacy_url = add_query_arg('session', rawurlencode($session_id), $legacy_url);
        }

        return $legacy_url;
    }

    /**
     * CSS/JS für Booking-iframes (Seite oder Shortcode). Wird nur einmal pro Request geladen.
     *
     * @param string $iframe_url
     */
    public function enqueue_booking_embed_assets($iframe_url = '') {
        static $enqueued = false;

        if ($enqueued) {
            return;
        }

        $enqueued = true;

        wp_enqueue_style(
            'orbance-embed',
            ORBANCE_URL . 'assets/css/embed.css',
            array(),
            ORBANCE_VERSION
        );

        $this->enqueue_front_custom_styles('orbance-embed');

        if ($iframe_url === '') {
            $iframe_url = $this->get_shop_base_url();
        }

        $parsed = wp_parse_url($iframe_url);
        $iframe_origin = $this->resolve_shop_origin($iframe_url);
        $shop_origin   = $this->resolve_shop_origin($this->get_shop_base_url());
        $app_origin    = $this->resolve_shop_origin($this->get_api_base());

        if ($iframe_origin === '' && !empty($parsed['scheme']) && !empty($parsed['host'])) {
            $iframe_origin = $parsed['scheme'] . '://' . $parsed['host'];
        }

        $allowed_origins = array_values(array_unique(array_filter(array(
            $iframe_origin,
            $shop_origin,
            $app_origin,
        ))));

        $shop_base     = $this->get_shop_base_url();
        $script_url    = $shop_base !== '' ? $shop_base . '/embed.js' : '';
        $script_handle = 'orbance-embed-runtime';

        if ($script_url !== '') {
            wp_enqueue_script(
                $script_handle,
                $script_url,
                array(),
                ORBANCE_VERSION,
                true
            );
        } else {
            $script_handle = 'orbance-iframe-resize';
            wp_enqueue_script(
                $script_handle,
                ORBANCE_URL . 'assets/js/iframe-resize.js',
                array(),
                ORBANCE_VERSION,
                true
            );
        }

        wp_localize_script($script_handle, 'OrbanceEmbed', array(
            'allowedOrigin'  => $iframe_origin !== '' ? $iframe_origin : $shop_origin,
            'allowedOrigins' => $allowed_origins,
            'i18n'           => array(
                'opensInNewTab' => __('(opens in a new tab)', 'orbance'),
            ),
        ));

        // Badge is injected by shop embed.js; enhance new-tab hints on the host page.
        wp_enqueue_script(
            'orbance-embed-a11y',
            ORBANCE_URL . 'assets/js/embed-a11y.js',
            array($script_handle),
            ORBANCE_VERSION,
            true
        );
    }

    public function settings() {
        return $this->settings;
    }

    /**
     * Primär-/Sekundärfarbe für native Event-Seiten.
     * Plugin-Einstellung schlägt Orbance-Provider-Farben.
     *
     * @param string $api_primary
     * @param string $api_secondary
     * @return array{primary: string, secondary: string}
     */
    public function get_events_theme_colors($api_primary = '', $api_secondary = '') {
        $settings = $this->get_settings();

        $primary = $settings['events_primary_color'] !== ''
            ? $settings['events_primary_color']
            : $api_primary;

        $secondary = $settings['events_secondary_color'] !== ''
            ? $settings['events_secondary_color']
            : $api_secondary;

        if ($primary === '') {
            $primary = '#2563eb';
        }

        if ($secondary === '') {
            $secondary = $primary;
        }

        // Secondary is used as a solid button background with white text (catalog CTA).
        // Darken light organizer custom colors until WCAG 1.4.3 AA (4.5:1) is met.
        $secondary = Orbance_Format::ensure_contrast_with_white($secondary, 4.5);

        return array(
            'primary'   => $primary,
            'secondary' => $secondary,
        );
    }

    /**
     * Darstellungsoptionen für Event-Detail und Listen.
     *
     * @return array{hero_height: int, hero_align: string, date_format: string}
     */
    public function get_events_display_settings() {
        $height = (int) $this->get_setting('event_hero_height', '320');

        if ($height < 180) {
            $height = 180;
        } elseif ($height > 600) {
            $height = 600;
        }

        $align = $this->get_setting('event_hero_align', 'left');

        if (!in_array($align, array('left', 'center'), true)) {
            $align = 'left';
        }

        $date_format = $this->get_setting('events_date_format', 'de');

        if (!in_array($date_format, array('de', 'wp', 'iso', 'en'), true)) {
            $date_format = 'de';
        }

        return array(
            'hero_height' => $height,
            'hero_align'  => $align,
            'date_format' => $date_format,
        );
    }

    /**
     * Headline sizes from events.css at the 16px root.
     * List/event titles use clamp(); these values are the desktop maximum.
     *
     * @return array<string, int>
     */
    public function get_headline_font_size_defaults() {
        return array(
            'events_fs_list_title'     => 32, // clamp(1.5em, 2.8vw, 2em)
            'events_fs_list_card'      => 16, // 1em
            'events_fs_detail_title'   => 40, // clamp(1.75em, 4vw, 2.5em)
            'events_fs_detail_section' => 20, // 1.25em
            'events_fs_detail_desc_h2' => 19, // 1.2em
            'events_fs_detail_desc_h3' => 18, // 1.1em
        );
    }

    /**
     * Custom CSS and headline sizes for Orbance front-end pages.
     *
     * @param string $handle Enqueued style handle to attach the CSS to.
     */
    public function enqueue_front_custom_styles($handle) {
        static $done = false;

        if ($done || $handle === '') {
            return;
        }

        $css = $this->build_front_custom_css();

        if ($css === '') {
            return;
        }

        wp_add_inline_style($handle, $css);
        $done = true;
    }

    /**
     * @return string
     */
    public function build_front_custom_css() {
        $settings  = $this->get_settings();
        $important = (!empty($settings['events_font_sizes_override']) && $settings['events_font_sizes_override'] === '1')
            ? ' !important'
            : '';

        $rules = array(
            'events_fs_list_title' => array(
                '.orbance-events-main h1.orbance-events-title',
                '.orbance-events-main .orbance-events-title',
            ),
            'events_fs_list_card' => array(
                '.orbance-events-main h2.orbance-event-card-title',
                '.orbance-events-main .orbance-event-card-title',
            ),
            'events_fs_detail_title' => array(
                '.orbance-event-main h1.orbance-event-title',
                '.orbance-event-main .orbance-event-title',
                '.orbance-booking-inline-main h1.orbance-event-title',
            ),
            'events_fs_detail_section' => array(
                '.orbance-event-main .orbance-event-section > h2',
                '.orbance-event-main .orbance-booking-card-head > h2',
                '.orbance-event-main .orbance-booking-card-head h2',
            ),
            'events_fs_detail_desc_h2' => array(
                '.orbance-event-main .orbance-event-description h2',
            ),
            'events_fs_detail_desc_h3' => array(
                '.orbance-event-main .orbance-event-description h3',
            ),
        );

        $chunks = array();

        $defaults = $this->get_headline_font_size_defaults();

        foreach ($rules as $key => $selectors) {
            $size = $this->sanitize_font_size_px(isset($settings[$key]) ? $settings[$key] : '');

            if ($size === '' && $important !== '' && isset($defaults[$key])) {
                $size = $this->sanitize_font_size_px($defaults[$key]);
            }

            if ($size === '') {
                continue;
            }

            $chunks[] = implode(', ', $selectors) . '{font-size:' . $size . $important . ';}';

            if ($key === 'events_fs_detail_title') {
                $px     = absint($size);
                $mobile = max(18, min(22, (int) round($px * 0.55)));
                $chunks[] = '@media (max-width:640px){.orbance-booking-inline-main h1.orbance-event-title,.orbance-booking-inline-main .orbance-event-title{font-size:' . $mobile . 'px' . $important . ';}}';
            }
        }

        $custom = $this->sanitize_front_css(isset($settings['events_custom_css']) ? $settings['events_custom_css'] : '');

        if ($custom !== '') {
            $chunks[] = $custom;
        }

        return implode("\n", $chunks);
    }

    /**
     * @param mixed $value
     * @return string Empty or e.g. 24px
     */
    public function sanitize_font_size_px($value) {
        if ($value === '' || $value === null) {
            return '';
        }

        $n = absint($value);

        if ($n < 10 || $n > 96) {
            return '';
        }

        return $n . 'px';
    }

    /**
     * @param mixed $css
     * @return string
     */
    public function sanitize_front_css($css) {
        $css = wp_strip_all_tags((string) $css);
        $css = preg_replace('/<\/?style\b[^>]*>/i', '', $css);

        if (!is_string($css)) {
            return '';
        }

        $css = str_ireplace(array('expression(', 'javascript:', 'behavior:', '@import'), '', $css);

        return trim($css);
    }
}

/**
 * Datums-/Zeitformatierung für native Event-Seiten.
 */
class Orbance_Format {

    /**
     * Darkens a hex color until white text on it meets the given contrast ratio.
     * Colors that already pass are returned unchanged (hue preserved).
     *
     * @param string $hex       #rgb or #rrggbb
     * @param float  $min_ratio WCAG contrast ratio (4.5 for normal text AA)
     * @return string
     */
    public static function ensure_contrast_with_white($hex, $min_ratio = 4.5) {
        $hex = is_string($hex) ? trim($hex) : '';

        if ($hex === '' || !preg_match('/^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $hex)) {
            return is_string($hex) ? $hex : '';
        }

        if (strlen($hex) === 4) {
            $hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
        }

        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));

        for ($step = 0; $step < 40; $step++) {
            if (self::contrast_ratio_against_white($r, $g, $b) >= $min_ratio) {
                return sprintf('#%02x%02x%02x', $r, $g, $b);
            }

            $r = (int) max(0, floor($r * 0.92));
            $g = (int) max(0, floor($g * 0.92));
            $b = (int) max(0, floor($b * 0.92));
        }

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    /**
     * Relative luminance channel for sRGB (WCAG 2).
     *
     * @param float $channel 0–255
     * @return float
     */
    private static function relative_luminance_channel($channel) {
        $c = $channel / 255.0;

        return $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    }

    /**
     * Contrast ratio of an sRGB color against white.
     *
     * @param int $r
     * @param int $g
     * @param int $b
     * @return float
     */
    private static function contrast_ratio_against_white($r, $g, $b) {
        $l = (0.2126 * self::relative_luminance_channel($r))
            + (0.7152 * self::relative_luminance_channel($g))
            + (0.0722 * self::relative_luminance_channel($b));

        return (1.0 + 0.05) / ($l + 0.05);
    }

    /**
     * @param string $value API-String (YYYY-MM-DD oder YYYY-MM-DD HH:mm).
     * @return int|false
     */
    public static function parse_api_datetime($value) {
        if (!is_string($value) || trim($value) === '') {
            return false;
        }

        $ts = strtotime(trim($value));

        return $ts ? $ts : false;
    }

    /**
     * @param string $value
     * @return bool
     */
    public static function has_time_component($value) {
        if (!is_string($value)) {
            return false;
        }

        return (bool) preg_match('/\d{1,2}:\d{2}/', $value);
    }

    /**
     * @param int              $timestamp
     * @param Orbance_Plugin   $plugin
     * @param bool             $include_time
     * @return string
     */
    public static function format_timestamp($timestamp, Orbance_Plugin $plugin, $include_time = true) {
        $format_key = $plugin->get_setting('events_date_format', 'de');

        switch ($format_key) {
            case 'iso':
                if ($include_time) {
                    return wp_date('Y-m-d H:i', $timestamp);
                }
                return wp_date('Y-m-d', $timestamp);

            case 'en':
                if ($include_time) {
                    return wp_date('M j, Y, g:i A', $timestamp);
                }
                return wp_date('M j, Y', $timestamp);

            case 'wp':
                $date_fmt = get_option('date_format');
                if ($include_time) {
                    return wp_date($date_fmt . ' ' . get_option('time_format'), $timestamp);
                }
                return wp_date($date_fmt, $timestamp);

            case 'de':
            default:
                if ($include_time) {
                    return wp_date('d.m.Y, H:i', $timestamp) . ' Uhr';
                }
                return wp_date('d.m.Y', $timestamp);
        }
    }

    /**
     * @param string         $value
     * @param Orbance_Plugin $plugin
     * @return string Unescaped plain text (escape at output).
     */
    public static function format_datetime($value, Orbance_Plugin $plugin) {
        if ($value === '') {
            return '';
        }

        $ts = self::parse_api_datetime($value);

        if (!$ts) {
            return $value;
        }

        return self::format_timestamp($ts, $plugin, self::has_time_component($value));
    }

    /**
     * @param string         $start
     * @param string         $end
     * @param Orbance_Plugin $plugin
     * @return string Unescaped plain text (escape at output).
     */
    public static function format_datetime_range($start, $end, Orbance_Plugin $plugin) {
        if ($start === '') {
            return '';
        }

        $start_ts = self::parse_api_datetime($start);
        $end_ts   = $end !== '' ? self::parse_api_datetime($end) : false;

        if (!$start_ts) {
            return $start;
        }

        if (!$end_ts || $start === $end) {
            return self::format_datetime($start, $plugin);
        }

        $same_day = wp_date('Y-m-d', $start_ts) === wp_date('Y-m-d', $end_ts);
        $format_key = $plugin->get_setting('events_date_format', 'de');

        if ($same_day && self::has_time_component($start) && self::has_time_component($end)) {
            if ($format_key === 'de') {
                $date_part  = wp_date('d.m.Y', $start_ts);
                $start_time = wp_date('H:i', $start_ts);
                $end_time   = wp_date('H:i', $end_ts);

                return $date_part . ', ' . $start_time . ' – ' . $end_time . ' Uhr';
            }

            if ($format_key === 'iso') {
                return wp_date('Y-m-d', $start_ts) . ' ' . wp_date('H:i', $start_ts) . ' – ' . wp_date('H:i', $end_ts);
            }
        }

        return self::format_timestamp($start_ts, $plugin, self::has_time_component($start))
            . ' – '
            . self::format_timestamp($end_ts, $plugin, self::has_time_component($end));
    }

    /**
     * Kompaktes Datum ohne Uhrzeit (z. B. 24.08.26).
     *
     * @param string         $value
     * @param Orbance_Plugin $plugin
     * @return string Unescaped plain text (escape at output).
     */
    public static function format_date_compact($value, Orbance_Plugin $plugin) {
        if ($value === '') {
            return '';
        }

        $timestamp = self::parse_api_datetime($value);

        if (!$timestamp) {
            return $value;
        }

        $format_key = $plugin->get_setting('events_date_format', 'de');

        switch ($format_key) {
            case 'iso':
                return wp_date('Y-m-d', $timestamp);
            case 'en':
                return wp_date('M j, Y', $timestamp);
            case 'wp':
                return wp_date(get_option('date_format'), $timestamp);
            case 'de':
            default:
                return wp_date('d.m.y', $timestamp);
        }
    }

    /**
     * Kompakte Datumsangabe ohne Uhrzeit (z. B. 24.08.26 – 10.09.26).
     *
     * @param string         $start
     * @param string         $end
     * @param Orbance_Plugin $plugin
     * @return string Unescaped plain text (escape at output).
     */
    public static function format_date_range_compact($start, $end, Orbance_Plugin $plugin) {
        $start_label = self::format_date_compact($start, $plugin);

        if ($start_label === '') {
            return '';
        }

        $start_ts = self::parse_api_datetime($start);
        $end_ts   = $end !== '' ? self::parse_api_datetime($end) : false;

        if (!$end_ts || !$start_ts || wp_date('Y-m-d', $start_ts) === wp_date('Y-m-d', $end_ts)) {
            return $start_label;
        }

        return $start_label . ' – ' . self::format_date_compact($end, $plugin);
    }

    /**
     * Text im Kategorie-Katalog (Akkordeon).
     *
     * @param array          $event
     * @param Orbance_Plugin $plugin
     * @return string Sicheres HTML oder leer.
     */
    public static function catalog_description_html(array $event, Orbance_Plugin $plugin) {
        $source = $plugin->get_setting('catalog_text_source', 'description');

        if (!in_array($source, array('none', 'description', 'short_description', 'short_description_only'), true)) {
            $source = 'description';
        }

        if ($source === 'none') {
            return '';
        }

        $max = absint($plugin->get_setting('catalog_text_max_chars', 160));
        $short_raw = isset($event['short_description']) ? (string) $event['short_description'] : '';
        $short_plain = trim(wp_strip_all_tags($short_raw));
        $full_raw = isset($event['description']) ? (string) $event['description'] : '';
        $full_plain = trim(wp_strip_all_tags($full_raw));
        $short_only = $source === 'short_description_only';

        if ($short_only && $short_plain === '') {
            return '';
        }

        if (($source === 'short_description' || $short_only) && $short_plain !== '') {
            $raw = $short_raw;
            $plain = $short_plain;
        } else {
            $raw = $full_raw;
            $plain = $full_plain;
        }

        if ($plain === '') {
            return '';
        }

        if ($max > 0) {
            if (function_exists('mb_strlen') ? mb_strlen($plain) > $max : strlen($plain) > $max) {
                $plain = rtrim(function_exists('mb_substr') ? mb_substr($plain, 0, $max) : substr($plain, 0, $max)) . '…';
            }

            return '<p>' . esc_html($plain) . '</p>';
        }

        return wp_kses_post(wpautop($raw));
    }
}

/**
 * Sprach-Flaggen für Kategorie-Karten (de/en).
 */
class Orbance_Locale {

    /**
     * @param string $locale de|en oder de_DE / en_US
     * @return string Escaped HTML
     */
    public static function flag_html($locale) {
        $code = strtolower(substr(trim((string) $locale), 0, 2));

        if ($code === 'en') {
            $label = __('English', 'orbance');
            $svg   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 60 30" width="24" height="12" aria-hidden="true" focusable="false">'
                . '<path fill="#012169" d="M0 0h60v30H0z"/>'
                . '<path stroke="#fff" stroke-width="6" d="M0 0l60 30M60 0L0 30"/>'
                . '<path stroke="#C8102E" stroke-width="4" d="M0 0l60 30M60 0L0 30"/>'
                . '<path stroke="#fff" stroke-width="10" d="M30 0v30M0 15h60"/>'
                . '<path stroke="#C8102E" stroke-width="6" d="M30 0v30M0 15h60"/>'
                . '</svg>';
        } else {
            $label = __('German', 'orbance');
            $svg   = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 5 3" width="24" height="14" aria-hidden="true" focusable="false">'
                . '<rect width="5" height="1" fill="#000"/>'
                . '<rect y="1" width="5" height="1" fill="#D00"/>'
                . '<rect y="2" width="5" height="1" fill="#FFCE00"/>'
                . '</svg>';
        }

        return '<span class="orbance-catalog-flag" title="' . esc_attr($label) . '" aria-label="' . esc_attr($label) . '">'
            . $svg
            . '</span>';
    }
}

/**
 * Standard-Event-Kategorien: Anzeigename und Kurzbeschreibung.
 */
class Orbance_Event_Category {

    /**
     * @param string $key  API-Kategorie-Key (seminar, custom:Webinar, …)
     * @param string $name API-Anzeigename oder Slug
     * @return string
     */
    public static function label($key, $name = '') {
        $slug = self::standard_slug($key, $name);

        if ($slug !== '') {
            $row = self::catalog();

            return $row[$slug]['label'];
        }

        $key = trim((string) $key);

        if (strpos($key, 'custom:') === 0) {
            $custom = trim(substr($key, 7));

            if ($custom !== '') {
                return $custom;
            }
        }

        $name = trim((string) $name);

        return $name !== '' ? $name : $key;
    }

    /**
     * @param string $key
     * @param string $name
     * @return string
     */
    public static function description($key, $name = '') {
        $slug = self::standard_slug($key, $name);

        if ($slug === '') {
            return '';
        }

        $row = self::catalog();

        return $row[$slug]['description'];
    }

    /**
     * @param string $key
     * @param string $name
     * @return string Leer, wenn keine Standardkategorie
     */
    private static function standard_slug($key, $name) {
        $aliases = array(
            'tradeshow'  => 'trade_show',
            'trade-show' => 'trade_show',
            'music'      => 'concert',
            'education'  => 'seminar',
        );

        $catalog = self::catalog();

        foreach (array($key, $name) as $candidate) {
            $slug = strtolower(trim((string) $candidate));

            if ($slug === '' || strpos($slug, 'custom:') === 0) {
                continue;
            }

            if (isset($aliases[$slug])) {
                $slug = $aliases[$slug];
            }

            if (isset($catalog[$slug])) {
                return $slug;
            }
        }

        return '';
    }

    /**
     * @return array<string, array{label: string, description: string}>
     */
    private static function catalog() {
        return array(
            'seminar'     => array(
                'label'       => __('Seminar', 'orbance'),
                'description' => __('Educational event with lectures and discussions', 'orbance'),
            ),
            'conference'  => array(
                'label'       => __('Conference', 'orbance'),
                'description' => __('Multi-day professional event with various tracks', 'orbance'),
            ),
            'concert'     => array(
                'label'       => __('Concert', 'orbance'),
                'description' => __('Music event with live performance', 'orbance'),
            ),
            'trade_show'  => array(
                'label'       => __('Trade show', 'orbance'),
                'description' => __('Exhibition for companies and products', 'orbance'),
            ),
            'workshop'    => array(
                'label'       => __('Workshop', 'orbance'),
                'description' => __('Interactive, hands-on learning session', 'orbance'),
            ),
            'lecture'     => array(
                'label'       => __('Lecture', 'orbance'),
                'description' => __('A single speech or a series of speeches', 'orbance'),
            ),
            'gala'        => array(
                'label'       => __('Gala / Banquet', 'orbance'),
                'description' => __('Formal evening event with dinner', 'orbance'),
            ),
            'exhibition'  => array(
                'label'       => __('Exhibition', 'orbance'),
                'description' => __('Presentation of art or objects', 'orbance'),
            ),
            'other'       => array(
                'label'       => __('Other', 'orbance'),
                'description' => __('Other type of event', 'orbance'),
            ),
        );
    }
}

/**
 * Restplätze aus der öffentlichen Event-API (nur wenn der Provider sie freigibt).
 */
class Orbance_Availability {

    /**
     * @param mixed $payload Listen- oder Detail-Payload
     * @return bool
     */
    public static function payload_enabled($payload) {
        return is_array($payload) && !empty($payload['show_availability']);
    }

    /**
     * @param mixed $item Event- oder Ticket-Array
     * @return int|null
     */
    public static function quantity_from($item) {
        if (!is_array($item) || !array_key_exists('available_quantity', $item)) {
            return null;
        }

        if (!is_numeric($item['available_quantity'])) {
            return null;
        }

        return (int) $item['available_quantity'];
    }

    /**
     * @param mixed $item Event- oder Ticket-Array
     * @return bool
     */
    public static function is_sold_out($item) {
        if (!is_array($item)) {
            return false;
        }

        if (array_key_exists('is_sold_out', $item)) {
            return !empty($item['is_sold_out']);
        }

        $quantity = self::quantity_from($item);

        return $quantity !== null && $quantity <= 0;
    }

    /**
     * @param int|null $quantity
     * @param string   $surface default|media
     * @return string Escaped HTML or empty string
     */
    public static function badge_html($quantity, $surface = 'default') {
        if ($quantity === null) {
            return '';
        }

        $qty      = (int) $quantity;
        $sold_out = $qty <= 0;
        $classes  = array('orbance-availability-badge');

        if ($sold_out) {
            $classes[] = 'orbance-availability-badge--soldout';
        }

        if ($surface === 'media') {
            $classes[] = 'orbance-availability-badge--media';
        }

        $label = $sold_out
            ? __('Sold out', 'orbance')
            : sprintf(
                /* translators: %d: remaining seats */
                _n('%d seat left', '%d seats left', $qty, 'orbance'),
                $qty
            );

        $icon = '<span class="orbance-availability-badge-icon" aria-hidden="true">'
            . '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
            . '<path d="M2 9a3 3 0 1 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 1 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/>'
            . '<path d="M13 5v2"/><path d="M13 17v2"/><path d="M13 11v2"/>'
            . '</svg></span>';

        return '<span class="' . esc_attr(implode(' ', $classes)) . '">'
            . $icon
            . '<span class="orbance-availability-badge-label">' . esc_html($label) . '</span>'
            . '</span>';
    }
}
