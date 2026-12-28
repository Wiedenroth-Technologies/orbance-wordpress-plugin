<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * WordPress-Admin-Bar: Deep-Link „In Orbance bearbeiten“ auf Event-/Booking-Seiten.
 * Kein Auto-Login – Orbance nutzt die normale Login-/MFA-Weiterleitung (?next=).
 */
class Orbance_Admin_Bar {

    /** @var Orbance_Plugin */
    private $plugin;

    public function __construct(Orbance_Plugin $plugin) {
        $this->plugin = $plugin;
    }

    public function register_hooks() {
        add_action('admin_bar_menu', array($this, 'add_nodes'), 80);
    }

    /**
     * @param WP_Admin_Bar $wp_admin_bar
     */
    public function add_nodes($wp_admin_bar) {
        if (!is_object($wp_admin_bar) || !method_exists($wp_admin_bar, 'add_node')) {
            return;
        }

        if (!is_user_logged_in() || !current_user_can('edit_posts')) {
            return;
        }

        if (!$this->plugin->is_connected()) {
            return;
        }

        $organization_id = trim((string) $this->plugin->get_setting('organization_id', ''));

        if ($organization_id === '' || !$this->is_uuid($organization_id)) {
            return;
        }

        $context = $this->plugin->router()->get_page_context();

        if (!is_array($context)) {
            return;
        }

        $view = isset($context['view']) ? (string) $context['view'] : '';

        if ($view === 'list') {
            $wp_admin_bar->add_node(
                array(
                    'id'    => 'orbance-events',
                    'title' => __('Events in Orbance', 'orbance'),
                    'href'  => $this->build_app_url('/organization/' . rawurlencode($organization_id) . '/events'),
                    'meta'  => array(
                        'target' => '_blank',
                        'rel'    => 'noopener noreferrer',
                    ),
                )
            );

            return;
        }

        if ($view !== 'event' && $view !== 'booking') {
            return;
        }

        $event = isset($context['event']) && is_array($context['event']) ? $context['event'] : null;

        if ($event === null) {
            return;
        }

        $event_id = isset($event['id']) ? trim((string) $event['id']) : '';

        if ($event_id === '' || !$this->is_uuid($event_id)) {
            return;
        }

        $edit_path = $this->plugin->event_uses_v2_booking($event)
            ? '/organization/' . rawurlencode($organization_id) . '/events/edit/' . rawurlencode($event_id)
            : '/organization/' . rawurlencode($organization_id) . '/events/edit/legacy/v1/' . rawurlencode($event_id);

        $wp_admin_bar->add_node(
            array(
                'id'    => 'orbance-edit-event',
                'title' => __('Edit in Orbance', 'orbance'),
                'href'  => $this->build_app_url($edit_path),
                'meta'  => array(
                    'target' => '_blank',
                    'rel'    => 'noopener noreferrer',
                    'title'  => __('Opens event editing in Orbance (sign-in may be required)', 'orbance'),
                ),
            )
        );
    }

    /**
     * @param string $path Absolute App-Pfad beginnend mit /.
     * @return string
     */
    private function build_app_url($path) {
        $base = rtrim($this->plugin->get_api_base(), '/');

        return $base . $path;
    }

    /**
     * @param string $value
     * @return bool
     */
    private function is_uuid($value) {
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $value
        );
    }
}
