<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Shortcodes zum Einbetten einzelner Orbance-Komponenten in beliebige Seiten/Beiträge.
 */
class Orbance_Shortcodes {

    /** @var Orbance_Plugin */
    private $plugin;

    /** @var int */
    private static $catalog_instance = 0;

    public function __construct(Orbance_Plugin $plugin) {
        $this->plugin = $plugin;
    }

    public function register_hooks() {
        add_shortcode('orbance_booking', array($this, 'render_booking'));
        add_shortcode('orbance_catalog', array($this, 'render_catalog'));
        add_action('wp_enqueue_scripts', array($this, 'maybe_enqueue_catalog_assets'));
    }

    /**
     * Katalog-Assets früh laden, wenn der Shortcode im Inhalt steht.
     */
    public function maybe_enqueue_catalog_assets() {
        if (!is_singular()) {
            return;
        }

        $post = get_post();

        if ($post && has_shortcode($post->post_content, 'orbance_catalog')) {
            $this->plugin->enqueue_catalog_assets();
        }
    }

    /**
     * Buchungsformular als Overlay, iframe oder externer Fallback.
     *
     * Attribute:
     *  - slug oder event (Pflicht): Event-Slug
     *  - mode: overlay|form (leer = form / Buchungsformular)
     *  - header: 0|1 – Event-Banner im iframe (Standard: 0)
     *  - theme: light|dark|system
     *  - locale: de|en
     *  - session: optionale Session-ID für Termin-Vorauswahl
     *  - class: zusätzliche CSS-Klasse am Wrapper
     *
     * @param array|string $atts
     * @return string
     */
    public function render_booking($atts) {
        $atts = shortcode_atts(
            array(
                'slug'    => '',
                'event'   => '',
                'mode'    => '',
                'header'  => '0',
                'theme'   => '',
                'locale'  => '',
                'session' => '',
                'class'   => '',
            ),
            $atts,
            'orbance_booking'
        );

        $slug = $this->plugin->sanitize_event_slug($atts['slug'] !== '' ? $atts['slug'] : $atts['event']);

        if ($slug === '') {
            return $this->render_notice(
                __('Please provide an event slug, e.g. [orbance_booking slug="my-event"].', 'orbance'),
                'error'
            );
        }

        if (!$this->plugin->is_connected() && $this->plugin->get_shop_base_url() === '') {
            return $this->render_notice(
                __('The ticket shop is not connected yet.', 'orbance'),
                'error'
            );
        }

        if (!$this->plugin->is_connected()) {
            return $this->render_notice(
                __('The booking form requires an Orbance connection.', 'orbance'),
                'error'
            );
        }

        $event = $this->plugin->api()->get_event_detail($slug);

        if ($event === null) {
            return $this->render_notice(
                __('Event not found.', 'orbance'),
                'error',
                sprintf(
                    /* translators: %s: event slug */
                    __('Slug: %s', 'orbance'),
                    $slug
                )
            );
        }

        if (!$this->plugin->event_uses_ticket_shop_booking($event)) {
            return $this->render_booking_legacy($slug, $event, $atts);
        }

        $mode = sanitize_key($atts['mode']);

        if ($mode === 'overlay') {
            return $this->render_booking_overlay($slug, $event, $atts);
        }

        return $this->render_booking_iframe($slug, $event, $atts);
    }

    /**
     * @param string $slug
     * @param array  $event
     * @param array  $atts
     * @return string
     */
    private function build_booking_embed_overrides(array $atts) {
        $overrides = array(
            'header' => $atts['header'] === '1' ? '1' : '0',
            'nav'    => '0',
            'footer' => '0',
        );

        if (in_array($atts['theme'], array('light', 'dark', 'system'), true)) {
            $overrides['theme'] = $atts['theme'];
        }

        if (in_array($atts['locale'], array('de', 'en'), true)) {
            $overrides['locale'] = $atts['locale'];
        }

        return $overrides;
    }

    /**
     * @param string $slug
     * @param array  $event
     * @param array  $atts
     * @return string
     */
    private function render_booking_overlay($slug, array $event, array $atts) {
        $parent_url = $this->plugin->embed()->resolve_booking_parent_url('');
        $iframe_url = $this->plugin->build_booking_iframe_url(
            $slug,
            $parent_url,
            $this->build_booking_embed_overrides($atts),
            sanitize_text_field($atts['session']),
            $event
        );

        if ($iframe_url === '') {
            return $this->render_notice(
                __('The booking URL could not be created.', 'orbance'),
                'error'
            );
        }

        $event_title = isset($event['title']) ? $event['title'] : __('Booking', 'orbance');
        $booking_url = $this->plugin->api()->booking_url($slug);
        $extra_class = sanitize_html_class($atts['class']);
        $classes     = trim('orbance-booking-shortcode orbance-booking-shortcode--overlay ' . $extra_class);

        $this->plugin->enqueue_booking_overlay_assets(
            array(
                'autoOpen'  => false,
                'iframeUrl' => $iframe_url,
                'title'     => $event_title,
            )
        );

        ob_start();
        ?>
        <div class="<?php echo esc_attr($classes); ?>">
            <a
                class="orbance-booking-shortcode__legacy-link"
                href="<?php echo esc_url($booking_url); ?>"
                data-orbance-booking-open
                data-iframe-url="<?php echo esc_url($iframe_url); ?>"
                data-booking-title="<?php echo esc_attr($event_title); ?>"
                aria-haspopup="dialog"
            >
                <?php esc_html_e('Book now', 'orbance'); ?>
            </a>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * @param string $slug
     * @param array  $event
     * @param array  $atts
     * @return string
     */
    private function render_booking_iframe($slug, array $event, array $atts) {
        $iframe_url = $this->plugin->build_booking_iframe_url(
            $slug,
            $this->plugin->embed()->resolve_booking_parent_url(''),
            $this->build_booking_embed_overrides($atts),
            sanitize_text_field($atts['session']),
            $event
        );

        if ($iframe_url === '') {
            return $this->render_notice(
                __('The booking URL could not be created.', 'orbance'),
                'error'
            );
        }

        $this->plugin->enqueue_booking_embed_assets($iframe_url);

        $title       = isset($event['title']) ? $event['title'] : __('Booking', 'orbance');
        $extra_class = sanitize_html_class($atts['class']);
        $classes     = trim('orbance-booking-shortcode orbance-booking-shortcode--iframe ' . $extra_class);

        return $this->plugin->embed()->render_booking_embed_mount(
            $iframe_url,
            $title,
            array(
                'class'  => $classes,
                'locale' => $atts['locale'],
                'v1'     => !$this->plugin->event_uses_v2_booking($event),
            )
        );
    }

    /**
     * @param string $slug
     * @param array  $event
     * @param array  $atts
     * @return string
     */
    private function render_booking_legacy($slug, array $event, array $atts) {
        $session     = sanitize_text_field($atts['session']);
        $legacy_url  = $this->plugin->get_legacy_booking_url($slug, $event, $session);
        $event_title = isset($event['title']) ? $event['title'] : '';
        $extra_class = sanitize_html_class($atts['class']);
        $classes     = trim('orbance-booking-shortcode orbance-booking-shortcode--legacy ' . $extra_class);

        ob_start();
        ?>
        <div class="<?php echo esc_attr($classes); ?>">
            <div class="orbance-booking-shortcode__legacy-card">
                <p class="orbance-booking-shortcode__legacy-title">
                    <?php esc_html_e('External booking form', 'orbance'); ?>
                </p>
                <p class="orbance-booking-shortcode__legacy-text">
                    <?php
                    if ($event_title !== '') {
                        printf(
                            /* translators: %s: Event title */
                            esc_html__('Booking for “%s” continues in the main Orbance application.', 'orbance'),
                            esc_html($event_title)
                        );
                    } else {
                        esc_html_e('Booking for this event continues in the main Orbance application.', 'orbance');
                    }
                    ?>
                </p>
                <?php if ($legacy_url !== '') : ?>
                    <a
                        class="orbance-booking-shortcode__legacy-link"
                        href="<?php echo esc_url($legacy_url); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <?php esc_html_e('Open booking form', 'orbance'); ?>
                        <span class="screen-reader-text">
                            <?php esc_html_e('(opens in a new tab)', 'orbance'); ?>
                        </span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * Kategorien als Karten, Events der Auswahl als Akkordeon.
     *
     * Attribute:
     *  - title, subtitle: optionale Überschriften über den Karten (leer = keine)
     *  - events_title: Überschrift über der Eventliste (Standard: Events)
     *  - flags / show_flags: 0|1 – Sprachflagge je Kategorie (Standard: aus)
     *  - class: zusätzliche CSS-Klasse am Wrapper
     *
     * @param array|string $atts
     * @return string
     */
    public function render_catalog($atts) {
        $atts = shortcode_atts(
            array(
                'title'         => '',
                'subtitle'      => '',
                'events_title'  => '',
                'flags'         => '0',
                'show_flags'    => '',
                'class'         => '',
            ),
            $atts,
            'orbance_catalog'
        );

        if (!$this->plugin->is_connected()) {
            return $this->render_notice(
                __('The ticket shop is not connected yet.', 'orbance'),
                'error'
            );
        }

        $payload = $this->plugin->api()->get_catalog_payload();

        if ($payload === null) {
            return $this->render_notice(
                __('Events could not be loaded. Please check the connection.', 'orbance'),
                'error'
            );
        }

        $show_flags = $this->att_is_true(
            $atts['show_flags'] !== '' ? $atts['show_flags'] : $atts['flags'],
            false
        );

        $groups = $this->build_catalog_groups(
            isset($payload['events']) && is_array($payload['events']) ? $payload['events'] : array(),
            isset($payload['categories']) && is_array($payload['categories']) ? $payload['categories'] : array()
        );

        $api_primary   = '';
        $api_secondary = '';

        if (!empty($payload['provider']['primary_color'])) {
            $api_primary = (string) $payload['provider']['primary_color'];
        }

        if (!empty($payload['provider']['secondary_color'])) {
            $api_secondary = (string) $payload['provider']['secondary_color'];
        }

        if (($api_primary === '' || $api_secondary === '') && !empty($groups[0]['events'][0]) && is_array($groups[0]['events'][0])) {
            $sample = $groups[0]['events'][0];

            if ($api_primary === '' && !empty($sample['provider']['primary_color'])) {
                $api_primary = (string) $sample['provider']['primary_color'];
            } elseif ($api_primary === '' && !empty($sample['organization']['primary_color'])) {
                $api_primary = (string) $sample['organization']['primary_color'];
            }

            if ($api_secondary === '' && !empty($sample['provider']['secondary_color'])) {
                $api_secondary = (string) $sample['provider']['secondary_color'];
            } elseif ($api_secondary === '' && !empty($sample['organization']['secondary_color'])) {
                $api_secondary = (string) $sample['organization']['secondary_color'];
            }
        }

        $colors = $this->plugin->get_events_theme_colors($api_primary, $api_secondary);
        self::$catalog_instance++;

        $this->plugin->enqueue_catalog_assets();

        if ($this->catalog_needs_overlay($groups)) {
            $this->plugin->enqueue_booking_overlay_assets(
                array(
                    'autoOpen'  => false,
                    'iframeUrl' => $this->plugin->get_shop_base_url(),
                    'title'     => __('Booking', 'orbance'),
                )
            );
        }

        $events_title = sanitize_text_field($atts['events_title']);

        if ($events_title === '') {
            $events_title = __('Events', 'orbance');
        }

        $catalog_events = $this->flatten_catalog_events($groups);

        $template_vars = array(
            'catalog_id'        => 'orbance-catalog-' . self::$catalog_instance,
            'title'             => sanitize_text_field($atts['title']),
            'subtitle'          => sanitize_text_field($atts['subtitle']),
            'events_title'      => $events_title,
            'show_flags'        => $show_flags,
            'extra_class'       => sanitize_html_class($atts['class']),
            'groups'            => $groups,
            'catalog_events'    => $catalog_events,
            'filter_venues'     => Orbance_Event_Filters::venues($payload, $catalog_events),
            'filter_groups'     => Orbance_Event_Filters::tag_groups($payload, $catalog_events),
            'filter_categories' => array(),
            'show_availability' => !empty($payload['show_availability']),
            'primary'           => $colors['primary'],
            'secondary'         => $colors['secondary'],
            'plugin'            => $this->plugin,
            'api'               => $this->plugin->api(),
        );

        return $this->render_catalog_template($template_vars);
    }

    /**
     * @param array $vars
     * @return string
     */
    private function render_catalog_template(array $vars) {
        foreach ($vars as $key => $value) {
            $$key = $value;
        }

        unset($vars, $key, $value);

        ob_start();
        include ORBANCE_DIR . 'templates/catalog.php';

        return (string) ob_get_clean();
    }

    /**
     * @param array $events
     * @param array $categories
     * @return array<int, array{key: string, name: string, description: string, locale: string, events: array}>
     */
    private function build_catalog_groups(array $events, array $categories) {
        $by_key = array();

        foreach ($events as $event) {
            if (!is_array($event)) {
                continue;
            }

            $key = $this->event_category_key($event);

            if (!isset($by_key[$key])) {
                $by_key[$key] = array();
            }

            $by_key[$key][] = $event;
        }

        $groups = array();
        $seen   = array();

        foreach ($categories as $row) {
            if (!is_array($row) || empty($row['key'])) {
                continue;
            }

            $key = (string) $row['key'];

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $name       = isset($row['name']) && (string) $row['name'] !== '' ? (string) $row['name'] : $key;
            $groups[]   = array(
                'key'         => $key,
                'name'        => Orbance_Event_Category::label($key, $name),
                'description' => Orbance_Event_Category::description($key, $name),
                'locale'      => isset($row['locale']) ? (string) $row['locale'] : 'de',
                'events'      => isset($by_key[$key]) ? $by_key[$key] : array(),
            );
        }

        foreach ($by_key as $key => $list) {
            if (isset($seen[$key])) {
                continue;
            }

            $name = $key;
            if (!empty($list[0]['category']) && is_string($list[0]['category'])) {
                $name = $list[0]['category'];
            }

            $groups[] = array(
                'key'         => $key,
                'name'        => Orbance_Event_Category::label($key, $name),
                'description' => Orbance_Event_Category::description($key, $name),
                'locale'      => isset($list[0]['category_locale']) ? (string) $list[0]['category_locale'] : 'de',
                'events'      => $list,
            );
        }

        $groups = array_values(
            array_filter(
                $groups,
                static function ($group) {
                    return !empty($group['events']);
                }
            )
        );

        return $groups;
    }

    /**
     * @param array $groups
     * @return array
     */
    private function flatten_catalog_events(array $groups) {
        $out  = array();
        $seen = array();

        foreach ($groups as $group) {
            if (empty($group['events']) || !is_array($group['events'])) {
                continue;
            }

            foreach ($group['events'] as $event) {
                if (!is_array($event)) {
                    continue;
                }

                $id = isset($event['id']) ? (string) $event['id'] : '';

                if ($id === '') {
                    $id = isset($event['slug']) ? (string) $event['slug'] : '';
                }

                if ($id === '' || isset($seen[$id])) {
                    continue;
                }

                $seen[$id] = true;
                $out[]     = $event;
            }
        }

        return $out;
    }

    /**
     * @param array $groups
     * @return bool
     */
    private function catalog_needs_overlay(array $groups) {
        foreach ($groups as $group) {
            if (empty($group['events']) || !is_array($group['events'])) {
                continue;
            }

            foreach ($group['events'] as $event) {
                if (!is_array($event)) {
                    continue;
                }

                if ($this->plugin->event_uses_wordpress_overlay_booking($event)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param array $event
     * @return string
     */
    private function event_category_key(array $event) {
        if (!empty($event['category_key']) && is_string($event['category_key'])) {
            return $event['category_key'];
        }

        $category = isset($event['category']) ? trim((string) $event['category']) : '';

        return $category !== '' ? $category : 'other';
    }

    /**
     * @param mixed $value
     * @param bool  $default
     * @return bool
     */
    private function att_is_true($value, $default = false) {
        $raw = strtolower(trim((string) $value));

        if ($raw === '') {
            return $default;
        }

        if (in_array($raw, array('1', 'true', 'yes', 'on'), true)) {
            return true;
        }

        if (in_array($raw, array('0', 'false', 'no', 'off'), true)) {
            return false;
        }

        return $default;
    }

    /**
     * @param array $event
     * @return string
     */
    public static function event_location(array $event) {
        $venue = isset($event['venue']) && is_array($event['venue']) ? $event['venue'] : array();
        $name  = isset($venue['name']) ? trim((string) $venue['name']) : '';

        if ($name !== '') {
            return $name;
        }

        $city = isset($venue['address_city']) ? trim((string) $venue['address_city']) : '';

        if ($city !== '') {
            return $city;
        }

        if (!empty($venue['is_virtual'])) {
            return __('Online', 'orbance');
        }

        return '';
    }

    /**
     * @param string $message
     * @param string $type error|info
     * @param string $debug Nur für Admins sichtbar.
     * @return string
     */
    private function render_notice($message, $type = 'info', $debug = '') {
        if ($debug !== '' && current_user_can('manage_options')) {
            $message .= ' ' . $debug;
        }

        $role = $type === 'error' ? 'alert' : 'status';

        return sprintf(
            '<div class="orbance-booking-shortcode orbance-booking-shortcode--%1$s" role="%2$s"><p>%3$s</p></div>',
            esc_attr($type),
            esc_attr($role),
            esc_html($message)
        );
    }
}
