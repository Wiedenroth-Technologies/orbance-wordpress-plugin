<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Übernimmt die echten WordPress-URLs (/events, /event/{slug}, /event/{slug}/booking).
 * Liste und Event-Detail nativ; Buchung über Ticket-Shop als Overlay oder iframe.
 */
class Orbance_Router {

    /** @var Orbance_Plugin */
    private $plugin;

    /** @var array|null Kontext für das aktuelle Template. */
    private $page_context = null;

    public function __construct(Orbance_Plugin $plugin) {
        $this->plugin = $plugin;
    }

    public function register_hooks() {
        add_action('init', array($this, 'register_rewrite_rules'));
        add_filter('query_vars', array($this, 'register_query_vars'));
        add_action('template_redirect', array($this, 'maybe_prepare_page'));
        add_filter('template_include', array($this, 'load_template'));
    }

    /** Registriert die Rewrite-Rules für die Shop-Pfade. */
    public function register_rewrite_rules() {
        add_rewrite_rule('^events/?$', 'index.php?orbance_view=list', 'top');
        add_rewrite_rule(
            '^event/([^/]+)/booking/?$',
            'index.php?orbance_view=booking&orbance_slug=$matches[1]',
            'top'
        );
        add_rewrite_rule(
            '^event/([^/]+)/?$',
            'index.php?orbance_view=event&orbance_slug=$matches[1]',
            'top'
        );
    }

    /** Macht die eigenen Query-Vars für WP bekannt. */
    public function register_query_vars($vars) {
        $vars[] = 'orbance_view';
        $vars[] = 'orbance_slug';

        return $vars;
    }

    /**
     * Liefert den vorbereiteten Seiten-Kontext für das Template.
     *
     * @return array|null
     */
    public function get_page_context() {
        return $this->page_context;
    }

    /** Legacy-Alias für Embed-Templates. */
    public function get_embed_context() {
        return $this->page_context;
    }

    /**
     * Prüft, ob der Shop für native Seiten verbunden ist.
     */
    private function require_connected() {
        if (!$this->plugin->is_connected()) {
            status_header(503);
            wp_die(
                esc_html__('The ticket shop is not connected yet. Please connect it in the Orbance plugin.', 'orbance'),
                esc_html__('Ticket shop not connected', 'orbance'),
                array('response' => 503)
            );
        }
    }

    /** Bereitet Assets und Kontext vor, wenn eine Orbance-URL aufgerufen wird. */
    public function maybe_prepare_page() {
        $view = get_query_var('orbance_view');

        if (!$view) {
            return;
        }

        $slug = $this->plugin->sanitize_event_slug(get_query_var('orbance_slug'));

        switch ($view) {
            case 'booking':
                $this->prepare_booking($slug);
                break;
            case 'event':
                $this->prepare_event_detail($slug);
                break;
            case 'list':
            default:
                $this->prepare_events_list();
                break;
        }
    }

    /** Booking: Overlay/iframe über Ticket-Shop oder externer Fallback. */
    private function prepare_booking($slug) {
        if (!$this->plugin->is_connected() && $this->plugin->get_shop_base_url() === '') {
            status_header(503);
            wp_die(
                esc_html__('The ticket shop is not connected yet. Please connect it in the Orbance plugin.', 'orbance'),
                esc_html__('Ticket shop not connected', 'orbance'),
                array('response' => 503)
            );
        }

        if ($slug === '') {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            return;
        }

        $event = $this->plugin->is_connected() ? $this->plugin->api()->get_event_detail($slug) : null;

        if ($event === null) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            return;
        }

        if (!$this->plugin->event_uses_ticket_shop_booking($event)) {
            $this->prepare_booking_legacy_notice($slug, $event);

            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public booking query arg, not a form action.
        $session_id = isset($_GET['session']) ? sanitize_text_field(wp_unslash($_GET['session'])) : '';
        $parent_url = $this->plugin->embed()->resolve_booking_parent_url($slug);
        $iframe_url = $this->plugin->build_booking_iframe_url($slug, $parent_url, array(), $session_id, $event);

        if ($iframe_url === '') {
            status_header(500);
            wp_die(esc_html__('The booking URL could not be created.', 'orbance'));
        }

        $page_title = isset($event['title']) ? $event['title'] : __('Booking', 'orbance');

        // /event/{slug}/booking ist immer das Formular — Overlay macht auf einer eigenen Seite keinen Sinn.
        $this->prepare_page_embed(
            'booking',
            $slug,
            $iframe_url,
            $page_title,
            $event
        );
    }

    /**
     * Buchung: iframe zum Ticket-Shop.
     *
     * @param string     $view
     * @param string     $slug
     * @param string     $iframe_url
     * @param string     $page_title
     * @param array|null $event Event-Detail (für Header auf der Buchungsseite).
     */
    private function prepare_page_embed($view, $slug, $iframe_url, $page_title, $event = null) {
        $render_mode = ($view === 'booking') ? 'booking_inline' : 'embed';

        $this->page_context = array(
            'iframe_url'  => $iframe_url,
            'page_title'  => $page_title,
            'view'        => $view,
            'slug'        => $slug,
            'render_mode' => $render_mode,
        );

        if ($render_mode === 'booking_inline' && is_array($event)) {
            $show_header = $this->plugin->booking_page_shows_header();
            $this->page_context['event']       = $event;
            $this->page_context['show_header'] = $show_header;
            $this->page_context['event_url']   = $this->plugin->api()->event_url($slug);
            $this->page_context['events_url']  = $this->plugin->api()->events_url();

            if ($show_header) {
                $api_primary   = !empty($event['provider']['primary_color']) ? $event['provider']['primary_color'] : '';
                $api_secondary = !empty($event['provider']['secondary_color']) ? $event['provider']['secondary_color'] : '';

                if ($api_primary === '' && !empty($event['organization']['primary_color'])) {
                    $api_primary = $event['organization']['primary_color'];
                }

                if ($api_secondary === '' && !empty($event['organization']['secondary_color'])) {
                    $api_secondary = $event['organization']['secondary_color'];
                }

                $theme   = $this->plugin->get_events_theme_colors($api_primary, $api_secondary);
                $display = $this->plugin->get_events_display_settings();

                $this->page_context['primary_color']   = $theme['primary'];
                $this->page_context['secondary_color'] = $theme['secondary'];
                $this->page_context['display']         = $display;
            }
        }

        $this->plugin->enqueue_booking_embed_assets($iframe_url);

        if ($render_mode === 'booking_inline') {
            wp_enqueue_style(
                'orbance-events',
                ORBANCE_URL . 'assets/css/events.css',
                array(),
                ORBANCE_VERSION
            );
            $this->plugin->enqueue_front_custom_styles('orbance-events');
        }

        $this->finalize_page_context();
    }

    /** Legacy-Buchung: Hinweis + Weiterleitung zur Haupt-App (kein iframe). */
    private function prepare_booking_legacy_notice($slug, array $event) {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public booking query arg, not a form action.
        $session_id = isset($_GET['session']) ? sanitize_text_field(wp_unslash($_GET['session'])) : '';
        $legacy_url = $this->plugin->get_legacy_booking_url($slug, $event, $session_id);

        $this->page_context = array(
            'page_title'         => __('Booking', 'orbance'),
            'view'               => 'booking',
            'slug'               => $slug,
            'render_mode'        => 'booking_legacy',
            'event_title'        => isset($event['title']) ? $event['title'] : '',
            'legacy_booking_url' => $legacy_url,
            'event_url'          => $this->plugin->api()->event_url($slug),
        );

        wp_enqueue_style(
            'orbance-events',
            ORBANCE_URL . 'assets/css/events.css',
            array(),
            ORBANCE_VERSION
        );
        wp_enqueue_script(
            'orbance-booking-legacy',
            ORBANCE_URL . 'assets/js/booking-legacy.js',
            array(),
            ORBANCE_VERSION,
            true
        );

        wp_localize_script('orbance-booking-legacy', 'OrbanceBookingLegacy', array(
            'legacyUrl' => $legacy_url,
            'i18n'      => array(
                'opened' => __('The external form opened in a new tab.', 'orbance'),
            ),
        ));

        $this->finalize_page_context();
    }

    /** Events-Liste: native Darstellung. */
    private function prepare_events_list() {
        $this->require_connected();

        $api      = $this->plugin->api();
        $payload  = $api->get_catalog_payload();
        $provider = is_array($payload) && isset($payload['provider']) ? $payload['provider'] : array();

        if ($payload === null) {
            $status = $api->get_last_status();
            $message = __('Events could not be loaded. Please check the connection.', 'orbance');

            if ($status === 401) {
                $message = __('Events could not be loaded. The shop rejected the token. For beta, the shop URL must be https://{provider}.beta.shop.orbance.com — reconnect or set that URL in development mode.', 'orbance');
            }

            status_header(503);
            wp_die(
                esc_html($message),
                esc_html__('Events unavailable', 'orbance'),
                array('response' => 503)
            );
        }

        $api_primary   = isset($provider['primary_color']) ? $provider['primary_color'] : '';
        $api_secondary = isset($provider['secondary_color']) ? $provider['secondary_color'] : '';

        if ($api_primary === '' && !empty($payload['events'][0]['organization']['primary_color'])) {
            $api_primary = $payload['events'][0]['organization']['primary_color'];
        }

        if ($api_secondary === '' && !empty($payload['events'][0]['organization']['secondary_color'])) {
            $api_secondary = $payload['events'][0]['organization']['secondary_color'];
        }

        $theme = $this->plugin->get_events_theme_colors($api_primary, $api_secondary);

        $this->page_context = array(
            'page_title'      => __('Events', 'orbance'),
            'view'            => 'list',
            'slug'            => '',
            'render_mode'     => 'events',
            'events_data'     => $payload,
            'provider_name'   => isset($provider['name']) ? $provider['name'] : '',
            'primary_color'   => $theme['primary'],
            'secondary_color' => $theme['secondary'],
        );

        $this->enqueue_events_assets(true);
        $this->finalize_page_context();
    }

    /** Event-Detail: immer native Darstellung. */
    private function prepare_event_detail($slug) {
        $this->require_connected();

        if ($slug === '') {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            return;
        }

        $api   = $this->plugin->api();
        $event = $api->get_event_detail($slug);

        if ($event === null) {
            global $wp_query;
            $wp_query->set_404();
            status_header(404);
            return;
        }

        $api_primary   = !empty($event['provider']['primary_color']) ? $event['provider']['primary_color'] : '';
        $api_secondary = !empty($event['provider']['secondary_color']) ? $event['provider']['secondary_color'] : '';

        if ($api_primary === '' && !empty($event['organization']['primary_color'])) {
            $api_primary = $event['organization']['primary_color'];
        }

        if ($api_secondary === '' && !empty($event['organization']['secondary_color'])) {
            $api_secondary = $event['organization']['secondary_color'];
        }

        $theme   = $this->plugin->get_events_theme_colors($api_primary, $api_secondary);
        $display = $this->plugin->get_events_display_settings();

        $booking_url           = $this->plugin->api()->booking_url($slug);
        $booking_iframe_url    = '';
        $booking_uses_overlay  = false;

        if ($this->plugin->event_uses_wordpress_overlay_booking($event)) {
            $parent_url = $this->plugin->embed()->resolve_booking_parent_url($slug);
            $booking_iframe_url = $this->plugin->build_booking_iframe_url($slug, $parent_url, array(), '', $event);
            $booking_uses_overlay = $booking_iframe_url !== '';

            if ($booking_uses_overlay) {
                $event_title = isset($event['title']) ? $event['title'] : __('Booking', 'orbance');

                $this->plugin->enqueue_booking_overlay_assets(
                    array(
                        'autoOpen'  => false,
                        'iframeUrl' => $booking_iframe_url,
                        'title'     => $event_title,
                    )
                );
            }
        }

        $this->page_context = array(
            'page_title'           => isset($event['title']) ? $event['title'] : __('Event', 'orbance'),
            'view'                 => 'event',
            'slug'                 => $slug,
            'render_mode'          => 'event',
            'event'                => $event,
            'primary_color'        => $theme['primary'],
            'secondary_color'      => $theme['secondary'],
            'display'              => $display,
            'booking_url'          => $booking_url,
            'booking_iframe_url'   => $booking_iframe_url,
            'booking_uses_overlay' => $booking_uses_overlay,
            'events_url'           => $this->plugin->api()->events_url(),
        );

        $this->enqueue_events_assets(false);
        $this->finalize_page_context();
    }

    private function finalize_page_context() {
        status_header(200);

        add_filter('document_title_parts', array($this, 'filter_document_title'));
        add_filter('body_class', array($this, 'filter_body_class'));

        if ($this->page_context['render_mode'] === 'embed') {
            do_action('orbance_embed_before_iframe', $this->page_context);
        }
    }

    private function enqueue_events_assets($is_list) {
        $leaflet_base = ORBANCE_URL . 'assets/vendor/leaflet/';
        $style_deps = array('orbance-leaflet');

        if ($is_list) {
            $this->plugin->enqueue_catalog_assets();
            $style_deps[] = 'orbance-catalog';
        }

        wp_enqueue_style(
            'orbance-leaflet',
            $leaflet_base . 'leaflet.css',
            array(),
            '1.9.4'
        );
        wp_enqueue_style(
            'orbance-events',
            ORBANCE_URL . 'assets/css/events.css',
            $style_deps,
            ORBANCE_VERSION
        );
        $this->plugin->enqueue_front_custom_styles('orbance-events');

        wp_enqueue_script(
            'orbance-leaflet',
            $leaflet_base . 'leaflet.js',
            array(),
            '1.9.4',
            true
        );

        wp_add_inline_script(
            'orbance-leaflet',
            'if (typeof L !== "undefined" && L.Icon && L.Icon.Default) { L.Icon.Default.mergeOptions({ imagePath: '
            . wp_json_encode($leaflet_base . 'images/')
            . ' }); }',
            'after'
        );

        if ($is_list) {
            $events_data = isset($this->page_context['events_data']) && is_array($this->page_context['events_data'])
                ? $this->page_context['events_data']
                : array();

            wp_enqueue_script(
                'orbance-events-list',
                ORBANCE_URL . 'assets/js/events-list.js',
                array('orbance-leaflet', 'orbance-catalog'),
                ORBANCE_VERSION,
                true
            );

            wp_localize_script('orbance-events-list', 'OrbanceEvents', array(
                'ajaxUrl'           => admin_url('admin-ajax.php'),
                'nonce'             => wp_create_nonce('orbance_events'),
                'showAvailability'  => !empty($events_data['show_availability']) ? '1' : '0',
                'i18n'    => array(
                    'overview'       => __('Overview', 'orbance'),
                    'map'            => __('Map', 'orbance'),
                    'calendar'       => __('Calendar', 'orbance'),
                    'loading'        => __('Loading…', 'orbance'),
                    'noEvents'       => __('No events found.', 'orbance'),
                    'month'          => __('Month', 'orbance'),
                    'week'           => __('Week', 'orbance'),
                    'day'            => __('Day', 'orbance'),
                    'today'          => __('Today', 'orbance'),
                    'eventsAt'       => __('Events', 'orbance'),
                    'mapLabel'       => __('Map of venues', 'orbance'),
                    'calPrev'        => __('Previous', 'orbance'),
                    'calNext'        => __('Next', 'orbance'),
                    'calModes'       => __('Calendar view', 'orbance'),
                    'soldOut'        => __('Sold out', 'orbance'),
                    /* translators: %d: remaining seats */
                    'seatsLeftOne'   => _n('%d seat left', '%d seats left', 1, 'orbance'),
                    /* translators: %d: remaining seats */
                    'seatsLeftMany'  => _n('%d seat left', '%d seats left', 2, 'orbance'),
                    'weekdays'  => array(
                        __('Mon', 'orbance'),
                        __('Tue', 'orbance'),
                        __('Wed', 'orbance'),
                        __('Thu', 'orbance'),
                        __('Fri', 'orbance'),
                        __('Sat', 'orbance'),
                        __('Sun', 'orbance'),
                    ),
                    'months'    => array(
                        __('January', 'orbance'),
                        __('February', 'orbance'),
                        __('March', 'orbance'),
                        __('April', 'orbance'),
                        __('May', 'orbance'),
                        __('June', 'orbance'),
                        __('July', 'orbance'),
                        __('August', 'orbance'),
                        __('September', 'orbance'),
                        __('October', 'orbance'),
                        __('November', 'orbance'),
                        __('December', 'orbance'),
                    ),
                ),
            ));
        } else {
            wp_enqueue_script(
                'orbance-event-detail',
                ORBANCE_URL . 'assets/js/event-detail.js',
                array('orbance-leaflet'),
                ORBANCE_VERSION,
                true
            );
        }
    }

    /** Setzt den Seitentitel für Theme-kompatible Ausgabe. */
    public function filter_document_title($parts) {
        if ($this->page_context && !empty($this->page_context['page_title'])) {
            $parts['title'] = $this->page_context['page_title'];
        }

        return $parts;
    }

    /** Markiert Orbance-Seiten am body-Element. */
    public function filter_body_class($classes) {
        if (!$this->page_context) {
            return $classes;
        }

        $classes[] = 'orbance-page';
        $classes[] = 'orbance-page--' . sanitize_html_class($this->page_context['view']);

        if ($this->page_context['render_mode'] === 'embed') {
            $classes[] = 'orbance-embed-page';
            $classes[] = 'orbance-embed-page--' . sanitize_html_class($this->page_context['view']);
        }

        if ($this->page_context['render_mode'] === 'booking_legacy') {
            $classes[] = 'orbance-booking-legacy-page';
        }

        if ($this->page_context['render_mode'] === 'booking_inline') {
            $classes[] = 'orbance-booking-inline-page';
        }

        if ($this->page_context['render_mode'] === 'booking_overlay') {
            $classes[] = 'orbance-booking-overlay-page';
        }

        return $classes;
    }

    /** Lädt das passende Plugin-Template. */
    public function load_template($template) {
        if (!$this->page_context) {
            return $template;
        }

        if ($this->page_context['render_mode'] === 'embed') {
            return ORBANCE_DIR . 'templates/embed-page.php';
        }

        if ($this->page_context['render_mode'] === 'booking_inline') {
            return ORBANCE_DIR . 'templates/booking-inline-page.php';
        }

        if ($this->page_context['render_mode'] === 'booking_legacy') {
            return ORBANCE_DIR . 'templates/booking-legacy-notice.php';
        }

        if ($this->page_context['render_mode'] === 'booking_overlay') {
            return ORBANCE_DIR . 'templates/booking-overlay-page.php';
        }

        if ($this->page_context['render_mode'] === 'event') {
            return ORBANCE_DIR . 'templates/event-detail.php';
        }

        return ORBANCE_DIR . 'templates/events-list.php';
    }
}
