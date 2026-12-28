<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Baut die iframe-URLs für Liste, Event-Detail und Buchungsformular,
 * inkl. Embed-Parameter (embed/header/nav/footer/theme/locale).
 *
 * Shop-Navigation und -Footer sind im WP-Embed immer aus – Navigation/Footer
 * kommen vom WordPress-Theme. Event-Header im iframe standardmäßig aus;
 * Shortcodes können header="1" setzen. tracking=0 (No-Tracking): kein
 * Cookie-Banner/Analytics im iframe. Der WordPress-Event-Header auf der
 * eigenen Buchungsseite steuert booking_page_show_header.
 */
class Orbance_Embed {

    /** @var Orbance_Plugin */
    private $plugin;

    public function __construct(Orbance_Plugin $plugin) {
        $this->plugin = $plugin;
    }

    /**
     * Gemeinsame Embed-Parameter aus den Admin-Einstellungen.
     *
     * @param array $overrides Pro-Seitentyp überschreibbare Werte.
     * @return array
     */
    private function base_params(array $overrides = array()) {
        $settings = $this->plugin->get_settings();

        $params = array(
            'embed'    => '1',
            'source'   => 'wordpress',
            'header'   => '0',
            'nav'      => '0',
            'footer'   => '0',
            // Kein Analytics/Sentry im WP-iframe → kein Cookie-Banner nötig.
            'tracking' => '0',
        );

        $theme = $settings['embed_theme'];

        if ($theme === 'light' || $theme === 'dark' || $theme === 'system') {
            $params['theme'] = $theme;
        }

        $locale = $settings['embed_locale'];

        if ($locale !== '') {
            $params['locale'] = $locale;
        }

        return array_merge($params, $overrides);
    }

    /** Hängt Parameter an eine Shop-URL an. */
    private function build_url($path, array $params) {
        $base = $this->plugin->get_shop_base_url();

        if ($base === '') {
            return '';
        }

        $url = $base . $path;

        return add_query_arg(array_map('rawurlencode', $params), $url);
    }

    /** iframe-URL der Events-Liste (Shop-Home). */
    public function list_url(array $overrides = array()) {
        return $this->build_url('/', $this->base_params($overrides));
    }

    /** iframe-URL der Event-Detailseite. */
    public function event_url($slug, array $overrides = array()) {
        $slug = trim((string) $slug);

        if ($slug === '') {
            return '';
        }

        return $this->build_url(
            '/event/' . rawurlencode($slug),
            $this->base_params($overrides)
        );
    }

    /** iframe-URL des Buchungsformulars. */
    public function booking_url($slug, array $overrides = array()) {
        $slug = trim((string) $slug);

        if ($slug === '') {
            return '';
        }

        $parent_url = isset($overrides['parent_url']) ? trim((string) $overrides['parent_url']) : '';

        if ($parent_url !== '') {
            unset($overrides['parent_url']);
        }

        $params = $this->base_params($overrides);

        if ($parent_url !== '') {
            $params['parent_url'] = $parent_url;
        }

        return $this->build_url('/embed/event/' . rawurlencode($slug) . '/booking', $params);
    }

    /**
     * WordPress-Seiten-URL für parent_url (Rückkehr nach Redirect-Zahlungen).
     *
     * @param string $slug Event-Slug für Plugin-Routen.
     * @return string
     */
    public function resolve_booking_parent_url($slug = '') {
        $slug = $this->plugin->sanitize_event_slug($slug);

        if ($slug !== '') {
            return home_url('/event/' . rawurlencode($slug) . '/booking');
        }

        if (is_singular()) {
            $permalink = get_permalink();

            if (is_string($permalink) && $permalink !== '') {
                return $permalink;
            }
        }

        $request_uri = isset($_SERVER['REQUEST_URI'])
            ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']))
            : '/';

        return home_url($request_uri);
    }

    /**
     * Schlanker Embed-Platzhalter: iframe und Badge erzeugt embed.js.
     *
     * @param string $iframe_url
     * @param string $title
     * @param array  $args class, fill, locale, keep_focus, theme, v1
     * @return string
     */
    public function render_booking_embed_mount($iframe_url, $title, array $args = array()) {
        $raw_class   = isset($args['class']) ? (string) $args['class'] : '';
        $split       = preg_split('/\s+/', 'orbance-embed ' . $raw_class);
        $class_parts = is_array($split)
            ? array_filter(array_map('sanitize_html_class', $split))
            : array('orbance-embed');

        $is_v1 = !empty($args['v1']) || $this->plugin->is_v1_booking_iframe_url($iframe_url);

        if ($is_v1) {
            $class_parts[] = 'orbance-embed--v1';
        }

        $classes     = implode(' ', array_unique($class_parts));
        $fill       = !empty($args['fill']);
        $keep_focus = array_key_exists('keep_focus', $args) ? (string) $args['keep_focus'] : '';
        $locale     = isset($args['locale']) ? sanitize_key((string) $args['locale']) : '';
        $theme      = isset($args['theme']) ? (string) $args['theme'] : '';
        $settings   = $this->plugin->get_settings();

        if ($locale !== 'de' && $locale !== 'en') {
            $settings_locale = isset($settings['embed_locale']) ? $settings['embed_locale'] : '';
            $locale          = in_array($settings_locale, array('de', 'en'), true)
                ? $settings_locale
                : (strpos(determine_locale(), 'de') === 0 ? 'de' : 'en');
        }

        if ($theme !== 'light' && $theme !== 'dark' && $theme !== 'system') {
            $settings_theme = isset($settings['embed_theme']) ? $settings['embed_theme'] : 'system';
            $theme          = in_array($settings_theme, array('light', 'dark', 'system'), true)
                ? $settings_theme
                : 'system';
        }

        ob_start();
        ?>
        <div
            class="<?php echo esc_attr($classes); ?>"
            data-orbance-embed
            data-src="<?php echo esc_url($iframe_url); ?>"
            data-title="<?php echo esc_attr($title); ?>"
            data-locale="<?php echo esc_attr($locale); ?>"
            data-theme="<?php echo esc_attr($theme); ?>"
            <?php if ($is_v1) : ?>data-form-version="v1"<?php endif; ?>
            <?php if ($fill) : ?>data-orbance-embed-fill="1"<?php endif; ?>
            <?php if ($keep_focus === '0' || $keep_focus === 'false') : ?>data-orbance-keep-focus="0"<?php endif; ?>
        ></div>
        <?php
        return (string) ob_get_clean();
    }
}
