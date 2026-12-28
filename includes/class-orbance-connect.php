<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Orbance-Connect-Flow: verbindet das Plugin per Portal-Login mit einem Provider.
 *
 * Ablauf:
 *  1. Admin klickt "Mit Orbance verbinden" -> Weiterleitung zu app.orbance.com/connect-plugin
 *     mit redirect_uri (admin-post-Callback), state (CSRF) und site (Blogname).
 *  2. Nutzer loggt sich ein, wählt einen Provider -> Redirect zurück mit ?code=...&state=...
 *  3. Callback prüft state, tauscht den Code via /api/v1/connect/exchange gegen ein Token
 *     und speichert Token + Provider-/Shop-Infos.
 */
class Orbance_Connect {

    const STATE_TRANSIENT_PREFIX = 'orbance_connect_state_';

    /** @var Orbance_Plugin */
    private $plugin;

    public function __construct(Orbance_Plugin $plugin) {
        $this->plugin = $plugin;
    }

    public function register_hooks() {
        add_action('admin_post_orbance_connect_start', array($this, 'handle_start'));
        add_action('admin_post_orbance_connect_callback', array($this, 'handle_callback'));
        add_action('admin_post_orbance_disconnect', array($this, 'handle_disconnect'));
        add_filter('allowed_redirect_hosts', array($this, 'allow_orbance_redirect_hosts'));
    }

    /**
     * Erlaubt wp_safe_redirect zum aktuellen Orbance-API-Host (Connect).
     *
     * @param string[] $hosts
     * @return string[]
     */
    public function allow_orbance_redirect_hosts($hosts) {
        $api_host = wp_parse_url($this->plugin->get_api_base(), PHP_URL_HOST);

        if (is_string($api_host) && $api_host !== '' && !in_array($api_host, $hosts, true)) {
            $hosts[] = $api_host;
        }

        return $hosts;
    }

    /** URL, an die das Portal nach der Autorisierung zurückleitet. */
    private function callback_url() {
        return admin_url('admin-post.php?action=orbance_connect_callback');
    }

    /** URL der Plugin-Einstellungsseite (für Redirects nach dem Flow). */
    private function settings_url(array $args = array()) {
        return $this->plugin->get_overview_admin_url($args);
    }

    /** Startet den Connect-Flow und leitet zum Orbance-Portal weiter. */
    public function handle_start() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission.', 'orbance'));
        }

        check_admin_referer('orbance_connect_start');

        $state = wp_generate_password(24, false, false);
        set_transient(self::STATE_TRANSIENT_PREFIX . $state, '1', 15 * MINUTE_IN_SECONDS);

        $connect_url = add_query_arg(
            array(
                'source'       => 'wordpress',
                'redirect_uri' => $this->callback_url(),
                'state'        => $state,
                'site'         => get_bloginfo('name'),
            ),
            $this->plugin->get_api_base() . '/connect-plugin'
        );

        wp_safe_redirect($connect_url);
        exit;
    }

    /** Verarbeitet den Rücksprung vom Portal: state prüfen, Code gegen Token tauschen. */
    public function handle_callback() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission.', 'orbance'));
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended -- OAuth-style callback uses state transient.
        $state = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : '';
        $code  = isset($_GET['code']) ? sanitize_text_field(wp_unslash($_GET['code'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if ($state === '' || $code === '') {
            wp_safe_redirect($this->settings_url(array('orbance_error' => 'missing_params')));
            exit;
        }

        $transient_key = self::STATE_TRANSIENT_PREFIX . $state;

        if (get_transient($transient_key) !== '1') {
            wp_safe_redirect($this->settings_url(array('orbance_error' => 'invalid_state')));
            exit;
        }

        delete_transient($transient_key);

        $result = $this->exchange_code($code);

        if (is_wp_error($result)) {
            wp_safe_redirect($this->settings_url(array('orbance_error' => 'exchange_failed')));
            exit;
        }

        $this->plugin->update_settings(array(
            'token'               => isset($result['token']) ? $result['token'] : '',
            'provider_id'         => isset($result['provider_id']) ? $result['provider_id'] : '',
            'provider_short_name' => isset($result['provider_short_name']) ? $result['provider_short_name'] : '',
            'provider_name'       => isset($result['provider_name']) ? (string) $result['provider_name'] : '',
            'organization_id'     => isset($result['organization_id']) ? $result['organization_id'] : '',
            'shop_base_url'       => isset($result['shop_base_url']) ? $result['shop_base_url'] : '',
        ));

        wp_safe_redirect($this->settings_url(array('orbance_connected' => '1')));
        exit;
    }

    /** Tauscht den Authorization-Code gegen ein Token (Server-zu-Server). */
    private function exchange_code($code) {
        $endpoint = $this->plugin->get_api_base() . '/api/v1/connect/exchange';

        $response = wp_remote_post($endpoint, array(
            'timeout' => 20,
            'headers' => array('Content-Type' => 'application/json'),
            'body'    => wp_json_encode(array('code' => $code)),
        ));

        if (is_wp_error($response)) {
            return new WP_Error(
                $response->get_error_code(),
                $response->get_error_message(),
                array(
                    'endpoint' => $endpoint,
                    'type'     => 'http_transport',
                )
            );
        }

        $status   = wp_remote_retrieve_response_code($response);
        $raw_body = wp_remote_retrieve_body($response);
        $body     = json_decode($raw_body, true);

        if ($status !== 200 || !is_array($body) || empty($body['token'])) {
            $api_error = is_array($body) && isset($body['error']) ? (string) $body['error'] : '';

            return new WP_Error(
                'orbance_exchange_failed',
                $api_error !== '' ? $api_error : 'Exchange fehlgeschlagen.',
                array(
                    'endpoint'    => $endpoint,
                    'type'        => 'http_response',
                    'status_code' => $status,
                    'body'        => $raw_body,
                )
            );
        }

        return $body;
    }

    /** Trennt die Verbindung und löscht gespeicherte Verbindungs-Daten. */
    public function handle_disconnect() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission.', 'orbance'));
        }

        check_admin_referer('orbance_disconnect');

        $this->plugin->update_settings(array(
            'token'               => '',
            'provider_id'         => '',
            'provider_short_name' => '',
            'provider_name'       => '',
            'organization_id'     => '',
            'shop_base_url'       => '',
        ));

        wp_safe_redirect($this->settings_url(array('orbance_disconnected' => '1')));
        exit;
    }
}
