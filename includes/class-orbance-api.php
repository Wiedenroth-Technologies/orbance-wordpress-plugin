<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Serverseitiger HTTP-Client für die Orbance Public API v1 (Shop-Events).
 * Das Bearer-Token wird nie an den Browser weitergegeben.
 */
class Orbance_Api {

    /** @var Orbance_Plugin */
    private $plugin;

    public function __construct(Orbance_Plugin $plugin) {
        $this->plugin = $plugin;
    }

    public function register_hooks() {
        add_action('wp_ajax_orbance_events', array($this, 'ajax_events'));
        add_action('wp_ajax_nopriv_orbance_events', array($this, 'ajax_events'));
    }

    /**
     * Liefert die Basis-URL der Shop Public API.
     *
     * @return string
     */
    private function api_base() {
        return rtrim($this->plugin->get_shop_base_url(), '/');
    }

    /**
     * Gemeinsame Request-Header inkl. Bearer-Token.
     *
     * @return array
     */
    private function request_headers() {
        return array(
            'Authorization'       => 'Bearer ' . $this->plugin->get_setting('token'),
            'X-Orbance-Site-Origin' => home_url(),
            'Accept'              => 'application/json',
        );
    }

    /**
     * Führt einen GET-Request gegen die Public API v1 aus.
     *
     * @param string $path Relativer Pfad ab /api/v1/
     * @param array  $query Query-Parameter.
     * @return array{ok: bool, status: int, body: array|null, error: string}
     */
    private function get($path, array $query = array()) {
        $base = $this->api_base();

        if ($base === '') {
            $this->last_status = 503;

            return array(
                'ok'     => false,
                'status' => 503,
                'body'   => null,
                'error'  => __('Shop URL is missing.', 'orbance'),
            );
        }

        if (!$this->plugin->is_connected()) {
            $this->last_status = 503;

            return array(
                'ok'     => false,
                'status' => 503,
                'body'   => null,
                'error'  => __('The ticket shop is not connected.', 'orbance'),
            );
        }

        $url = $base . '/api/v1/' . ltrim($path, '/');

        if (!empty($query)) {
            $url = add_query_arg($query, $url);
        }

        $response = wp_remote_get(
            $url,
            array(
                'timeout' => 20,
                'headers' => $this->request_headers(),
            )
        );

        if (is_wp_error($response)) {
            $this->last_status = 500;

            return array(
                'ok'     => false,
                'status' => 500,
                'body'   => null,
                'error'  => $response->get_error_message(),
            );
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        $this->last_status = $status;
        $raw    = wp_remote_retrieve_body($response);
        $body   = json_decode($raw, true);

        if (!is_array($body)) {
            $body = null;
        }

        return array(
            'ok'     => $status >= 200 && $status < 300,
            'status' => $status,
            'body'   => $body,
            'error'  => '',
        );
    }

    /**
     * Events-Liste/Grid/Map/Kalender abrufen.
     *
     * @param string $view list|map|calendar|grid
     * @param int    $limit
     * @param int    $offset
     * @return array|null
     */
    public function get_events($view = 'list', $limit = 50, $offset = 0) {
        $result = $this->get(
            'events',
            array(
                'view'   => $view,
                'limit'  => max(1, min(100, (int) $limit)),
                'offset' => max(0, (int) $offset),
            )
        );

        if (!$result['ok']) {
            return null;
        }

        return $result['body'];
    }

    /**
     * Alle kommenden Events inkl. Kategorien (paginiert, kurz gecacht).
     *
     * @return array{events: array, categories: array, provider: array, filters: array, show_availability: bool}|null
     */
    public function get_catalog_payload() {
        $cache_key = 'orbance_catalog_' . md5(
            (string) $this->plugin->get_setting('token')
            . '|'
            . $this->plugin->get_shop_base_url()
        );
        $cached = get_transient($cache_key);

        if (is_array($cached) && isset($cached['events'])) {
            return $cached;
        }

        $all_events        = array();
        $categories        = array();
        $provider          = array();
        $filters           = array(
            'venues'     => array(),
            'tag_groups' => array(),
        );
        $show_availability = false;
        $offset            = 0;
        $limit             = 100;
        $pages             = 0;

        do {
            $page = $this->get_events('list', $limit, $offset);

            if ($page === null) {
                return $offset === 0 ? null : array(
                    'events'            => $all_events,
                    'categories'        => $categories,
                    'provider'          => $provider,
                    'filters'           => $filters,
                    'show_availability' => $show_availability,
                );
            }

            if (!empty($page['show_availability'])) {
                $show_availability = true;
            }

            if (empty($provider) && !empty($page['provider']) && is_array($page['provider'])) {
                $provider = $page['provider'];
            }

            if (empty($filters['venues']) && !empty($page['filters']['venues']) && is_array($page['filters']['venues'])) {
                $filters['venues'] = $page['filters']['venues'];
            }

            if (empty($filters['tag_groups']) && !empty($page['filters']['tag_groups']) && is_array($page['filters']['tag_groups'])) {
                $filters['tag_groups'] = $page['filters']['tag_groups'];
            }

            if (!empty($page['categories']) && is_array($page['categories'])) {
                $categories = $page['categories'];
            }

            $events = isset($page['events']) && is_array($page['events']) ? $page['events'] : array();
            $all_events = array_merge($all_events, $events);
            $has_more   = !empty($page['has_more']);
            $offset    += $limit;
            $pages++;
        } while ($has_more && $pages < 20);

        $payload = array(
            'events'            => $all_events,
            'categories'        => $categories,
            'provider'          => $provider,
            'filters'           => $filters,
            'show_availability' => $show_availability,
        );

        set_transient($cache_key, $payload, 5 * MINUTE_IN_SECONDS);

        return $payload;
    }

    /**
     * Veröffentlichtes Event für Admin-Beispiele (nächstes kommendes).
     *
     * @return array{slug: string, title: string}|null
     */
    public function get_example_event() {
        $cache_key = 'orbance_example_event';
        $cached    = get_transient($cache_key);

        if (is_array($cached) && isset($cached['slug'])) {
            return $cached['slug'] !== '' ? $cached : null;
        }

        if ($cached === 'none') {
            return null;
        }

        $event = $this->fetch_example_event();

        if ($event === null) {
            set_transient($cache_key, 'none', 5 * MINUTE_IN_SECONDS);

            return null;
        }

        set_transient($cache_key, $event, 5 * MINUTE_IN_SECONDS);

        return $event;
    }

    /** @return array{slug: string, title: string}|null */
    private function fetch_example_event() {
        $result = $this->get(
            'events',
            array(
                'view'   => 'list',
                'limit'  => 10,
                'offset' => 0,
                'status' => 'published',
            )
        );

        if (!$result['ok'] || !is_array($result['body']) || empty($result['body']['events'])) {
            return null;
        }

        foreach ($result['body']['events'] as $event) {
            if (!is_array($event) || empty($event['slug'])) {
                continue;
            }

            $slug  = $this->plugin->sanitize_event_slug($event['slug']);
            $title = isset($event['title']) ? trim((string) $event['title']) : '';

            if ($slug === '') {
                continue;
            }

            return array(
                'slug'  => $slug,
                'title' => $title,
            );
        }

        return null;
    }

    /**
     * Event-Detail abrufen.
     *
     * @param string $slug
     * @return array|null
     */
    public function get_event_detail($slug) {
        $slug = $this->plugin->sanitize_event_slug($slug);

        if ($slug === '') {
            return null;
        }

        $result = $this->get(
            'events/detail',
            array(
                'event_slug' => $slug,
            )
        );

        if (!$result['ok']) {
            return null;
        }

        return isset($result['body']['event']) ? $result['body']['event'] : null;
    }

    /**
     * Letzter HTTP-Status für Fehlerbehandlung in Templates.
     *
     * @return int
     */
    public function get_last_status() {
        return (int) $this->last_status;
    }

    /** @var int */
    private $last_status = 0;

    /**
     * WP-AJAX: Events-Daten für Tab-Wechsel (Map/Kalender).
     */
    public function ajax_events() {
        check_ajax_referer('orbance_events', 'nonce');

        $view = isset($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'list';

        if (!in_array($view, array('list', 'map', 'calendar', 'grid'), true)) {
            $view = 'list';
        }

        $result = $this->get('events', array('view' => $view));

        if (!$result['ok']) {
            wp_send_json_error(
                array(
                    'message' => $result['error'] !== '' ? $result['error'] : __('API error', 'orbance'),
                    'status'  => $result['status'],
                ),
                $result['status'] >= 400 ? $result['status'] : 500
            );
        }

        wp_send_json_success($result['body']);
    }

    /**
     * URL-Pfad für ein Event auf der WordPress-Site.
     *
     * @param string $slug
     * @return string
     */
    public function event_url($slug) {
        return home_url('/event/' . rawurlencode($this->plugin->sanitize_event_slug($slug)));
    }

    /**
     * URL-Pfad für die Buchung (iframe) auf der WordPress-Site.
     *
     * @param string $slug
     * @return string
     */
    public function booking_url($slug) {
        return home_url('/event/' . rawurlencode($this->plugin->sanitize_event_slug($slug)) . '/booking');
    }

    /**
     * Events-Liste-URL auf der WordPress-Site.
     *
     * @return string
     */
    public function events_url() {
        return home_url('/events');
    }
}
