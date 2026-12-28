<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Moderne Admin-Oberfläche: Übersicht, Einstellungen und Datenschutz-Vorlage.
 */
class Orbance_Settings {

    const PAGE_OVERVIEW = 'orbance';
    const PAGE_SETTINGS = 'orbance-settings';
    const PAGE_PRIVACY  = 'orbance-privacy';

    /** @var Orbance_Plugin */
    private $plugin;

    /** @var Orbance_Wt_Admin_Ui */
    private $ui;

    public function __construct(Orbance_Plugin $plugin) {
        $this->plugin = $plugin;
        $this->ui     = new Orbance_Wt_Admin_Ui(
            'orbance',
            ORBANCE_DIR . 'assets/css/wt-admin.css',
            ORBANCE_URL . 'assets/js/wt-admin.js',
            ORBANCE_VERSION
        );
    }

    public function register_hooks() {
        $this->ui->register_admin_hooks();
        add_action('admin_menu', array($this, 'register_menu'));
        add_action('admin_init', array($this, 'maybe_redirect_legacy_settings_url'));
        add_action('admin_init', array($this, 'maybe_unlock_dev_panel'));
        add_action('admin_init', array($this, 'maybe_save'));
        add_action('admin_post_orbance_leave_dev_mode', array($this, 'handle_leave_dev_mode'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_assets'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_menu_icon_styles'));
        add_action('in_admin_footer', array($this, 'render_wp_footer_brand'));
    }

    /**
     * Entwickler-Abschnitt freischalten: einmalig ?dev=true auf der Einstellungsseite.
     */
    public function maybe_unlock_dev_panel() {
        if (!current_user_can('manage_options')) {
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';

        if ($page !== self::PAGE_SETTINGS) {
            return;
        }

        $dev = isset($_GET['dev']) ? sanitize_text_field(wp_unslash($_GET['dev'])) : '';

        if ($dev !== 'true') {
            return;
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        update_user_meta(get_current_user_id(), 'orbance_dev_panel', '1');

        wp_safe_redirect($this->plugin->get_settings_admin_url());
        exit;
    }

    /**
     * Alte Lesezeichen unter Einstellungen → Orbance auf die neue Admin-Seite umleiten.
     */
    public function maybe_redirect_legacy_settings_url() {
        if (!is_admin() || !current_user_can('manage_options')) {
            return;
        }

        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        global $pagenow;

        if ($pagenow !== 'options-general.php') {
            return;
        }

        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';

        if ($page !== self::PAGE_OVERVIEW) {
            return;
        }
        $query_args = array();

        foreach ($_GET as $key => $value) {
            if (!is_string($key) || $key === 'page' || !is_scalar($value)) {
                continue;
            }

            $query_args[sanitize_key($key)] = sanitize_text_field(wp_unslash((string) $value));
        }
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        wp_safe_redirect($this->plugin->get_overview_admin_url($query_args));
        exit;
    }

    /** @return bool */
    public function is_dev_panel_visible() {
        if (!current_user_can('manage_options')) {
            return false;
        }

        return get_user_meta(get_current_user_id(), 'orbance_dev_panel', true) === '1';
    }

    /** Deaktiviert den Entwicklungsmodus und blendet die Entwickler-Ansicht aus. */
    public function handle_leave_dev_mode() {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission.', 'orbance'));
        }

        check_admin_referer('orbance_leave_dev_mode');

        $this->plugin->update_settings(array(
            'dev_mode' => '0',
        ));

        delete_user_meta(get_current_user_id(), 'orbance_dev_panel');

        wp_safe_redirect($this->plugin->get_settings_admin_url(array('orbance_dev_left' => '1')));
        exit;
    }

    public function register_menu() {
        add_menu_page(
            __('Orbance', 'orbance'),
            __('Orbance', 'orbance'),
            'manage_options',
            self::PAGE_OVERVIEW,
            array($this, 'render_overview_page'),
            ORBANCE_URL . 'assets/images/orbance-menu-icon.png',
            58
        );

        add_submenu_page(
            self::PAGE_OVERVIEW,
            __('Orbance', 'orbance'),
            __('Orbance', 'orbance'),
            'manage_options',
            self::PAGE_OVERVIEW,
            array($this, 'render_overview_page')
        );

        add_submenu_page(
            self::PAGE_OVERVIEW,
            __('Settings', 'orbance'),
            __('Settings', 'orbance'),
            'manage_options',
            self::PAGE_SETTINGS,
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            self::PAGE_OVERVIEW,
            __('Privacy', 'orbance'),
            __('Privacy', 'orbance'),
            'manage_options',
            self::PAGE_PRIVACY,
            array($this, 'render_privacy_page')
        );
    }

    /**
     * @return string
     */
    private function current_admin_page_slug() {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_key((string) wp_unslash($_GET['page'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if (in_array($page, $this->get_admin_page_slugs(), true)) {
            return $page;
        }

        return self::PAGE_OVERVIEW;
    }

    /** @return string[] */
    private function get_admin_page_slugs() {
        return array(
            self::PAGE_OVERVIEW,
            self::PAGE_SETTINGS,
            self::PAGE_PRIVACY,
        );
    }

    /** @return bool */
    private function is_orbance_admin_screen($hook = '') {
        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if (in_array($page, $this->get_admin_page_slugs(), true)) {
            return true;
        }

        $hooks = array(
            'toplevel_page_' . self::PAGE_OVERVIEW,
            self::PAGE_OVERVIEW . '_page_' . self::PAGE_OVERVIEW,
            self::PAGE_OVERVIEW . '_page_' . self::PAGE_SETTINGS,
            self::PAGE_OVERVIEW . '_page_' . self::PAGE_PRIVACY,
        );

        return $hook !== '' && in_array($hook, $hooks, true);
    }

    public function enqueue_assets($hook) {
        if (!$this->is_orbance_admin_screen($hook)) {
            return;
        }

        $this->ui->enqueue();
        $this->ui->enqueue_extra_css(ORBANCE_DIR . 'assets/css/wt-admin-orbance.css');

        // phpcs:disable WordPress.Security.NonceVerification.Recommended
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : '';
        // phpcs:enable WordPress.Security.NonceVerification.Recommended

        if ($page === self::PAGE_SETTINGS || $hook === self::PAGE_OVERVIEW . '_page_' . self::PAGE_SETTINGS) {
            wp_enqueue_script(
                'orbance-admin-settings',
                ORBANCE_URL . 'assets/js/admin-settings.js',
                array(),
                ORBANCE_VERSION,
                true
            );
        }

        if ($page === self::PAGE_PRIVACY || $hook === self::PAGE_OVERVIEW . '_page_' . self::PAGE_PRIVACY) {
            wp_enqueue_script(
                'orbance-admin-privacy',
                ORBANCE_URL . 'assets/js/admin-privacy.js',
                array(),
                ORBANCE_VERSION,
                true
            );
            wp_localize_script(
                'orbance-admin-privacy',
                'orbanceAdminPrivacy',
                array(
                    'copied' => __('Text with links has been copied.', 'orbance'),
                    'failed' => __('Copy failed – please select the text manually.', 'orbance'),
                )
            );
        }
    }

    public function enqueue_menu_icon_styles() {
        wp_enqueue_style(
            'orbance-admin-menu',
            ORBANCE_URL . 'assets/css/admin-menu.css',
            array(),
            ORBANCE_VERSION
        );
    }

    /** Speichert die Embed-/Dev-Optionen aus dem Formular. */
    public function maybe_save() {
        if (!isset($_POST['orbance_settings_submit'])) {
            return;
        }

        if (!current_user_can('manage_options')) {
            return;
        }

        check_admin_referer('orbance_settings_save');

        $theme = isset($_POST['embed_theme']) ? sanitize_text_field(wp_unslash($_POST['embed_theme'])) : 'system';

        if (!in_array($theme, array('light', 'dark', 'system'), true)) {
            $theme = 'system';
        }

        $locale = isset($_POST['embed_locale']) ? sanitize_text_field(wp_unslash($_POST['embed_locale'])) : '';

        if (!in_array($locale, array('', 'de', 'en'), true)) {
            $locale = '';
        }

        $hero_height = isset($_POST['event_hero_height']) ? absint(wp_unslash($_POST['event_hero_height'])) : 320;
        $hero_align  = isset($_POST['event_hero_align']) ? sanitize_text_field(wp_unslash($_POST['event_hero_align'])) : 'left';
        $date_format = isset($_POST['events_date_format']) ? sanitize_text_field(wp_unslash($_POST['events_date_format'])) : 'de';

        if ($hero_height < 180) {
            $hero_height = 180;
        } elseif ($hero_height > 600) {
            $hero_height = 600;
        }

        if (!in_array($hero_align, array('left', 'center'), true)) {
            $hero_align = 'left';
        }

        if (!in_array($date_format, array('de', 'wp', 'iso', 'en'), true)) {
            $date_format = 'de';
        }

        $catalog_text_source = isset($_POST['catalog_text_source'])
            ? sanitize_key(wp_unslash($_POST['catalog_text_source']))
            : 'description';

        if (!in_array($catalog_text_source, array('none', 'description', 'short_description', 'short_description_only'), true)) {
            $catalog_text_source = 'description';
        }

        $catalog_text_max_chars = isset($_POST['catalog_text_max_chars'])
            ? absint(wp_unslash($_POST['catalog_text_max_chars']))
            : 160;

        $booking_presentation = isset($_POST['booking_presentation'])
            ? sanitize_key(wp_unslash($_POST['booking_presentation']))
            : 'overlay';

        if (!in_array($booking_presentation, array('overlay', 'iframe'), true)) {
            $booking_presentation = 'overlay';
        }

        $values = array(
            'embed_theme'               => $theme,
            'embed_locale'              => $locale,
            'booking_presentation'      => $booking_presentation,
            'booking_page_show_header'  => isset($_POST['booking_page_show_header']) ? '1' : '0',
            'events_primary_color'   => $this->sanitize_hex_color(
                isset($_POST['events_primary_color'])
                    ? sanitize_text_field(wp_unslash($_POST['events_primary_color']))
                    : ''
            ),
            'events_secondary_color' => $this->sanitize_hex_color(
                isset($_POST['events_secondary_color'])
                    ? sanitize_text_field(wp_unslash($_POST['events_secondary_color']))
                    : ''
            ),
            'event_hero_height'  => (string) $hero_height,
            'event_hero_align'   => $hero_align,
            'events_date_format' => $date_format,
            'catalog_text_source' => $catalog_text_source,
            'catalog_text_max_chars' => $catalog_text_max_chars,
            'events_custom_css'  => $this->plugin->sanitize_front_css(
                isset($_POST['events_custom_css'])
                    ? wp_unslash($_POST['events_custom_css']) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- CSS is sanitized in sanitize_front_css().
                    : ''
            ),
            'events_font_sizes_override' => isset($_POST['events_font_sizes_override']) ? '1' : '0',
        );

        foreach (
            array(
                'events_fs_list_title',
                'events_fs_list_card',
                'events_fs_detail_title',
                'events_fs_detail_section',
                'events_fs_detail_desc_h2',
                'events_fs_detail_desc_h3',
            ) as $font_size_key
        ) {
            $values[$font_size_key] = $this->sanitize_posted_font_size(
                isset($_POST[$font_size_key]) ? sanitize_text_field(wp_unslash($_POST[$font_size_key])) : ''
            );
        }

        $existing = $this->plugin->get_settings();

        if (isset($_POST['legacy_form_styles_present'])) {
            $values['legacy_form_card_bg'] = $this->sanitize_hex_color(
                isset($_POST['legacy_form_card_bg'])
                    ? sanitize_text_field(wp_unslash($_POST['legacy_form_card_bg']))
                    : ''
            );
            $values['legacy_form_page_bg'] = $this->sanitize_hex_color(
                isset($_POST['legacy_form_page_bg'])
                    ? sanitize_text_field(wp_unslash($_POST['legacy_form_page_bg']))
                    : ''
            );
            $values['legacy_form_text_color'] = $this->sanitize_hex_color(
                isset($_POST['legacy_form_text_color'])
                    ? sanitize_text_field(wp_unslash($_POST['legacy_form_text_color']))
                    : ''
            );
            $values['legacy_form_button_text'] = $this->sanitize_hex_color(
                isset($_POST['legacy_form_button_text'])
                    ? sanitize_text_field(wp_unslash($_POST['legacy_form_button_text']))
                    : ''
            );
            $values['legacy_form_border_radius'] = $this->sanitize_posted_border_radius(
                isset($_POST['legacy_form_border_radius'])
                    ? sanitize_text_field(wp_unslash($_POST['legacy_form_border_radius']))
                    : ''
            );

            $radius_default = $this->plugin->get_legacy_form_style_defaults()['legacy_form_border_radius'];

            if ($values['legacy_form_border_radius'] === (string) $radius_default) {
                $values['legacy_form_border_radius'] = '';
            }
        } else {
            $values['legacy_form_card_bg']       = isset($existing['legacy_form_card_bg']) ? $existing['legacy_form_card_bg'] : '';
            $values['legacy_form_page_bg']       = isset($existing['legacy_form_page_bg']) ? $existing['legacy_form_page_bg'] : '';
            $values['legacy_form_text_color']    = isset($existing['legacy_form_text_color']) ? $existing['legacy_form_text_color'] : '';
            $values['legacy_form_button_text']   = isset($existing['legacy_form_button_text']) ? $existing['legacy_form_button_text'] : '';
            $values['legacy_form_border_radius'] = isset($existing['legacy_form_border_radius']) ? $existing['legacy_form_border_radius'] : '';
        }

        // Keep plugin CSS (including clamp) unless the size differs from the default
        // or the override toggle is on.
        if ($values['events_font_sizes_override'] !== '1') {
            foreach ($this->plugin->get_headline_font_size_defaults() as $fs_key => $fs_default) {
                if (isset($values[$fs_key]) && (string) $values[$fs_key] === (string) $fs_default) {
                    $values[$fs_key] = '';
                }
            }
        }

        if ($this->is_dev_panel_visible()) {
            $values['dev_mode'] = isset($_POST['dev_mode']) ? '1' : '0';
            $values['dev_api_base'] = $this->sanitize_base_url(
                isset($_POST['dev_api_base'])
                    ? sanitize_text_field(wp_unslash($_POST['dev_api_base']))
                    : ''
            );
            $values['dev_shop_base'] = $this->sanitize_base_url(
                isset($_POST['dev_shop_base'])
                    ? sanitize_text_field(wp_unslash($_POST['dev_shop_base']))
                    : ''
            );
        } else {
            $values['dev_mode']      = $existing['dev_mode'];
            $values['dev_api_base']  = $existing['dev_api_base'];
            $values['dev_shop_base'] = $existing['dev_shop_base'];
        }

        $this->plugin->update_settings($values);

        add_action('admin_notices', array($this, 'render_settings_saved_notice'));
    }

    /**
     * @param mixed $raw Unslashed posted value. The caller verifies the settings nonce.
     * @return string Empty or integer as string.
     */
    private function sanitize_posted_font_size($raw) {
        if (!is_scalar($raw)) {
            return '';
        }

        $raw = sanitize_text_field((string) $raw);

        if ($raw === '') {
            return '';
        }

        $px = $this->plugin->sanitize_font_size_px($raw);

        return $px === '' ? '' : (string) absint($px);
    }

    /**
     * @param mixed $raw Unslashed posted value. The caller verifies the settings nonce.
     * @return string Empty or integer as string (0–64).
     */
    private function sanitize_posted_border_radius($raw) {
        if (!is_scalar($raw)) {
            return '';
        }

        $raw = sanitize_text_field((string) $raw);

        if ($raw === '') {
            return '';
        }

        if (!preg_match('/^\d+$/', $raw)) {
            return '';
        }

        $px = absint($raw);

        if ($px > 64) {
            $px = 64;
        }

        return (string) $px;
    }

    public function render_settings_saved_notice() {
        echo '<div class="notice notice-success is-dismissible"><p>'
            . esc_html__('Settings saved.', 'orbance')
            . '</p></div>';
    }

    public function render_overview_page() {
        $this->render_admin_page('overview.php');
    }

    public function render_settings_page() {
        $this->render_admin_page('settings.php');
    }

    public function render_privacy_page() {
        $this->render_admin_page('privacy.php', array(
            'privacy_template_html'  => $this->get_privacy_policy_template_html(),
            'privacy_template_plain' => $this->get_privacy_policy_template_plain(),
            'privacy_check'          => $this->check_privacy_policy_snippet(),
        ));
    }

    /**
     * Wiedenroth-Footer direkt im WordPress-#wpfooter, damit keine Lücke entsteht.
     */
    public function render_wp_footer_brand() {
        if (!$this->is_orbance_admin_screen()) {
            return;
        }

        $policy_base = rtrim($this->plugin->get_api_base(), '/');
        $brand_img   = ORBANCE_URL . 'assets/images/wiedenroth-technologies.avif';

        $this->ui->footer(
            array(
                __('Legal notice', 'orbance') => $policy_base . '/policies/legal-notice',
                __('Privacy', 'orbance')      => $policy_base . '/policies/privacy',
                __('Terms', 'orbance')        => $policy_base . '/policies/terms',
                __('DPA', 'orbance')          => $policy_base . '/policies/avv',
            ),
            'https://wiedenroth.tech',
            $brand_img
        );
    }

    /** @deprecated 1.0.2 Kompatibilität für alte Menu-Callbacks. */
    public function render_page() {
        $this->render_overview_page();
    }

    /**
     * @param string $template Dateiname unter templates/admin/
     * @return string
     */
    private function resolve_admin_template_path($template) {
        $template = ltrim((string) $template, '/');
        $path     = ORBANCE_DIR . 'templates/admin/' . $template;

        return is_readable($path) ? $path : '';
    }

    /**
     * @param string $template
     * @param array<string, mixed> $extra
     */
    private function render_admin_page($template, array $extra = array()) {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission.', 'orbance'));
        }

        $shell_start = ORBANCE_DIR . 'templates/admin/admin-shell-start.php';
        $shell_end   = ORBANCE_DIR . 'templates/admin/admin-shell-end.php';
        $template_path = $this->resolve_admin_template_path($template);

        if ($template_path === '' || !is_readable($shell_start) || !is_readable($shell_end)) {
            echo '<div class="wrap"><div class="notice notice-error"><p><strong>Orbance:</strong> ';
            esc_html_e('Admin templates are missing or unreadable. Please reinstall the plugin completely.', 'orbance');
            echo '</p><p><code>' . esc_html($template_path !== '' ? $template_path : ORBANCE_DIR . 'templates/admin/' . $template) . '</code></p></div></div>';
            return;
        }

        $settings = $this->plugin->get_settings();
        $connected = $this->plugin->is_connected();
        $show_dev_panel = $this->is_dev_panel_visible();
        $leave_dev_mode_url = wp_nonce_url(
            admin_url('admin-post.php?action=orbance_leave_dev_mode'),
            'orbance_leave_dev_mode'
        );

        $example_event = null;
        if ($connected && $template === 'overview.php') {
            $example_event = $this->plugin->api()->get_example_event();
        }

        $privacy_template_html = isset($extra['privacy_template_html']) ? (string) $extra['privacy_template_html'] : '';
        $privacy_template_plain = isset($extra['privacy_template_plain']) ? (string) $extra['privacy_template_plain'] : '';
        $privacy_check = isset($extra['privacy_check']) && is_array($extra['privacy_check'])
            ? $extra['privacy_check']
            : null;
        $settings_url = $this->plugin->get_settings_admin_url();
        $privacy_url = $this->plugin->get_privacy_admin_url();
        $overview_url = $this->plugin->get_overview_admin_url();
        $portal_url = rtrim($this->plugin->get_api_base(), '/');
        $ui = $this->ui;
        $current_admin_page = $this->current_admin_page_slug();

        include $shell_start;
        include $template_path;
        include $shell_end;
    }

    /**
     * Prüft, ob der Orbance-Textbaustein (oder eine leichte Abwandlung) in der Datenschutzerklärung steht.
     *
     * @return array{
     *   status: string,
     *   message: string,
     *   detail: string,
     *   match_ratio: float,
     *   matched: int,
     *   total: int,
     *   page_id: int,
     *   page_url: string,
     *   edit_url: string,
     *   settings_url: string
     * }
     */
    public function check_privacy_policy_snippet() {
        $settings_privacy_url = admin_url('options-privacy.php');
        $result = array(
            'status'       => 'missing_page',
            'message'      => '',
            'detail'       => '',
            'match_ratio'  => 0.0,
            'matched'      => 0,
            'total'        => 0,
            'page_id'      => 0,
            'page_url'     => '',
            'edit_url'     => '',
            'settings_url' => $settings_privacy_url,
        );

        $page = $this->resolve_privacy_policy_page();

        if (!$page instanceof WP_Post) {
            $result['status']  = 'missing_page';
            $result['message'] = __('No privacy policy found.', 'orbance');
            $result['detail']  = __('Set a privacy policy page under Settings → Privacy or create a page with the permalink “privacy”.', 'orbance');
            return $result;
        }

        $result['page_id']  = (int) $page->ID;
        $result['page_url'] = (string) get_permalink($page);
        $result['edit_url'] = (string) get_edit_post_link($page->ID, 'raw');

        $policy_raw = $page->post_content;
        if (has_blocks($policy_raw)) {
            $policy_raw = do_blocks($policy_raw);
        }
        $policy_text = $this->normalize_privacy_text($policy_raw);

        if ($policy_text === '') {
            $result['status']  = 'empty';
            $result['message'] = __('The privacy policy is empty.', 'orbance');
            $result['detail']  = __('Add the Orbance snippet to your privacy policy and save the page.', 'orbance');
            return $result;
        }

        $markers = $this->get_privacy_snippet_markers();
        $matched = 0;
        $total   = count($markers);

        foreach ($markers as $marker) {
            if ($this->privacy_text_contains_marker($policy_text, $marker)) {
                $matched++;
            }
        }

        $result['matched']     = $matched;
        $result['total']       = $total;
        $result['match_ratio'] = $total > 0 ? $matched / $total : 0.0;

        if ($result['match_ratio'] >= 0.7) {
            $result['status']  = 'found';
            $result['message'] = __('Orbance notice found in the privacy policy.', 'orbance');
            $result['detail']  = __('The snippet (or a slight variation) is present on the privacy page.', 'orbance');
        } elseif ($result['match_ratio'] >= 0.35) {
            $result['status']  = 'partial';
            $result['message'] = __('Orbance notice only partly found.', 'orbance');
            $result['detail']  = sprintf(
                /* translators: 1: matched markers, 2: total markers */
                __('%1$d of %2$d markers were detected. Check whether the snippet was copied in full.', 'orbance'),
                $matched,
                $total
            );
        } else {
            $result['status']  = 'missing';
            $result['message'] = __('Orbance notice is missing from the privacy policy.', 'orbance');
            $result['detail']  = __('Copy the snippet below into your privacy policy and save the page. Slight adjustments are fine.', 'orbance');
        }

        return $result;
    }

    /**
     * @return WP_Post|null
     */
    private function resolve_privacy_policy_page() {
        $page_id = (int) get_option('wp_page_for_privacy_policy');

        if ($page_id > 0) {
            $page = get_post($page_id);
            if ($page instanceof WP_Post && $page->post_status === 'publish') {
                return $page;
            }
        }

        $slugs = array('datenschutz', 'datenschutzerklaerung', 'datenschutzerklärung', 'privacy-policy', 'privacy');

        foreach ($slugs as $slug) {
            $page = get_page_by_path($slug);
            if ($page instanceof WP_Post && $page->post_status === 'publish') {
                return $page;
            }
        }

        return null;
    }

    /**
     * Kennzeichen des Textbausteins – kurze, stabile Fragmente inkl. toleranter Alternativen.
     *
     * @return array<int, array{any_of: string[], fuzzy?: string}>
     */
    private function get_privacy_snippet_markers() {
        $settings = $this->plugin->get_settings();
        $provider_name = $settings['provider_name'] !== ''
            ? $settings['provider_name']
            : ($settings['provider_short_name'] !== '' ? $settings['provider_short_name'] : '');

        $markers = array(
            array(
                'any_of' => array(
                    'datenschutzhinweis zum ticketverkauf über orbance',
                    'ticketverkauf über orbance',
                    'wordpress-plugin „orbance“',
                    'wordpress-plugin "orbance"',
                    'wordpress-plugin orbance',
                    'privacy notice for ticket sales via orbance',
                    'ticket sales via orbance',
                ),
                'fuzzy' => 'wir nutzen auf unserer website das wordpress-plugin orbance um veranstaltungen darzustellen und tickets zu verkaufen',
            ),
            array(
                'any_of' => array(
                    'event-inhalte',
                    'orbance-servern',
                    'buchungsformular personenbezogene daten',
                    'event content',
                    'orbance servers',
                    'personal data is collected in the booking form',
                ),
                'fuzzy' => 'beim aufruf unserer veranstaltungsseiten werden event-inhalte von orbance-servern geladen und in unsere website eingebunden',
            ),
            array(
                'any_of' => array(
                    'art. 6 abs. 1 lit. b dsgvo',
                    'art 6 abs 1 lit b dsgvo',
                    'ticketkaufvertrags',
                    'art. 6(1)(b) gdpr',
                    'art 6(1)(b) gdpr',
                    'ticket purchase contract',
                ),
            ),
            array(
                'any_of' => array(
                    'auftragsverarbeitungsvertrag',
                    'orbance.com/policies/avv',
                    'data processing agreement',
                ),
            ),
            array(
                'any_of' => array(
                    'datenschutzerklärung von orbance',
                    'orbance.com/policies/privacy',
                    'orbance privacy policy',
                    'privacy policy of orbance',
                ),
            ),
            array(
                'any_of' => array(
                    'wiedenroth technologies',
                    'wiedenroth.tech',
                ),
            ),
            array(
                'any_of' => array(
                    'iframe oder overlay',
                    'ticket-shops per iframe',
                    'technisch notwendige cookies',
                    'iframe or overlay',
                    'technically necessary cookies',
                ),
                'fuzzy' => 'das plugin bindet inhalte des orbance-ticket-shops per iframe oder overlay ein',
            ),
            array(
                'any_of' => array(
                    'gesetzlichen aufbewahrungspflichten',
                    'buchungs- und rechnungsdaten',
                    'statutory retention period',
                    'booking and invoice data',
                ),
            ),
            array(
                'any_of' => array(
                    'recht auf auskunft, berichtigung, löschung',
                    'datenschutz-aufsichtsbehörde',
                    'datenübertragbarkeit sowie widerspruch',
                    'right to access, rectification, erasure',
                    'data protection supervisory authority',
                    'data portability and to object',
                ),
            ),
            array(
                'any_of' => array(
                    'impressum von orbance',
                    'orbance.com/policies/legal-notice',
                    'orbance legal notice',
                ),
            ),
        );

        if ($provider_name !== '' && $provider_name !== __('[Name of the organizer / ticket provider]', 'orbance')) {
            $markers[] = array(
                'any_of' => array(
                    $this->normalize_privacy_text($provider_name),
                ),
            );
        }

        $shop_url = $this->plugin->get_shop_base_url();
        if ($shop_url !== '') {
            $markers[] = array(
                'any_of' => array(
                    $this->normalize_privacy_text($shop_url),
                    $this->normalize_privacy_text(preg_replace('#^https?://#i', '', $shop_url)),
                ),
            );
        }

        return $markers;
    }

    /**
     * @param string $policy_text Normalisierter Seiteninhalt.
     * @param array{any_of: string[], fuzzy?: string} $marker
     * @return bool
     */
    private function privacy_text_contains_marker($policy_text, array $marker) {
        foreach ($marker['any_of'] as $candidate) {
            $needle = $this->normalize_privacy_text($candidate);
            if ($needle !== '' && strpos($policy_text, $needle) !== false) {
                return true;
            }
        }

        if (!empty($marker['fuzzy'])) {
            return $this->privacy_text_contains_similar(
                $policy_text,
                $this->normalize_privacy_text($marker['fuzzy']),
                78.0
            );
        }

        return false;
    }

    /**
     * Fuzzy-Suche: Fenster ähnlicher Länge im Haystack mit similar_text-Schwelle.
     *
     * @param string $haystack
     * @param string $needle
     * @param float  $threshold Prozent (0–100).
     * @return bool
     */
    private function privacy_text_contains_similar($haystack, $needle, $threshold = 78.0) {
        $needle_len = function_exists('mb_strlen') ? mb_strlen($needle) : strlen($needle);
        if ($needle_len < 24) {
            return false;
        }

        $hay_len = function_exists('mb_strlen') ? mb_strlen($haystack) : strlen($haystack);
        if ($hay_len === 0) {
            return false;
        }

        if (strpos($haystack, $needle) !== false) {
            return true;
        }

        $window = (int) min($hay_len, max($needle_len, (int) round($needle_len * 1.2)));
        $step   = max(12, (int) floor($needle_len / 3));

        for ($offset = 0; $offset + 24 <= $hay_len; $offset += $step) {
            $slice = function_exists('mb_substr')
                ? mb_substr($haystack, $offset, $window)
                : substr($haystack, $offset, $window);

            similar_text($slice, $needle, $percent);
            if ($percent >= $threshold) {
                return true;
            }

            if ($offset + $window >= $hay_len) {
                break;
            }
        }

        return false;
    }

    /**
     * @param string $text
     * @return string
     */
    private function normalize_privacy_text($text) {
        $text = wp_strip_all_tags((string) $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        if (function_exists('mb_strtolower')) {
            $text = mb_strtolower($text, 'UTF-8');
        } else {
            $text = strtolower($text);
        }

        $replacements = array(
            '„' => '"',
            '“' => '"',
            '”' => '"',
            '‚' => "'",
            '‘' => "'",
            '’' => "'",
            '–' => '-',
            '—' => '-',
            '‐' => '-',
            '‑' => '-',
            '…' => '...',
            "\xc2\xa0" => ' ',
        );
        $text = strtr($text, $replacements);

        // URLs vereinheitlichen (Trailing Slash, Schema).
        $text = preg_replace('#https?://#i', '', $text);
        $text = preg_replace('#\s+#u', ' ', $text);

        return trim((string) $text);
    }

    /**
     * @param string $url
     * @param string $label
     * @return string
     */
    private function format_privacy_policy_link($url, $label) {
        return '<a href="' . esc_url($url) . '">' . esc_html($label) . '</a>';
    }

    /**
     * HTML-Textbaustein für die Datenschutzerklärung (mit klickbaren Links zum Kopieren).
     *
     * @return string
     */
    public function get_privacy_policy_template_html() {
        $settings = $this->plugin->get_settings();
        $site_name = get_bloginfo('name');
        $site_url = home_url('/');
        $provider_name = $settings['provider_name'] !== ''
            ? $settings['provider_name']
            : ($settings['provider_short_name'] !== '' ? $settings['provider_short_name'] : __('[Name of the organizer / ticket provider]', 'orbance'));
        $shop_url = $this->plugin->get_shop_base_url();
        $shop_label = $shop_url !== '' ? $shop_url : __('[Shop URL after connecting to Orbance]', 'orbance');
        $orbance_privacy_url = 'https://orbance.com/policies/privacy';
        $orbance_avv_url = 'https://orbance.com/policies/avv';
        $orbance_legal_notice_url = 'https://orbance.com/policies/legal-notice';
        $wiedenroth_url = 'https://wiedenroth.tech';

        $html = '<h2>' . esc_html__('Privacy notice for ticket sales via Orbance', 'orbance') . '</h2>';
        $html .= '<p>' . sprintf(
            /* translators: 1: website name, 2: linked website URL */
            esc_html__('We use the WordPress plugin “Orbance” on our website %1$s (%2$s) to display events and sell tickets.', 'orbance'),
            '<strong>' . esc_html($site_name) . '</strong>',
            $this->format_privacy_policy_link($site_url, $site_url)
        ) . '</p>';
        $html .= '<p>' . sprintf(
            /* translators: %s: provider or organizer name */
            esc_html__('The organizer or provider of the ticket system is %s.', 'orbance'),
            esc_html($provider_name)
        ) . '</p>';

        $html .= '<h3>' . esc_html__('1. Scope of processing', 'orbance') . '</h3>';
        $html .= '<p>' . esc_html__('When our event pages are opened (e.g. /events, /event/{slug}), event content (text, images, dates, prices) is loaded from Orbance servers and embedded into our website. When tickets are booked, personal data is collected in the booking form (e.g. name, email address, invoice address if applicable, and other booking details) and processed via the Orbance platform to complete the booking.', 'orbance') . '</p>';

        $html .= '<h3>' . esc_html__('2. Legal basis', 'orbance') . '</h3>';
        $html .= '<p>' . esc_html__('Processing takes place to carry out pre-contractual measures and to fulfill the ticket purchase contract (Art. 6(1)(b) GDPR) and, where required, to protect legitimate interests in secure, functioning ticket sales (Art. 6(1)(f) GDPR).', 'orbance') . '</p>';

        $html .= '<h3>' . esc_html__('3. Recipients and data processing', 'orbance') . '</h3>';
        $html .= '<p>' . sprintf(
            /* translators: 1: provider name, 2: linked shop URL */
            esc_html__('The collected booking data is transferred to %1$s as part of ticket sales and processed via the Orbance platform (hosting, payments, ticket shop). Ticket shop: %2$s', 'orbance'),
            esc_html($provider_name),
            $shop_url !== ''
                ? $this->format_privacy_policy_link($shop_url, $shop_url)
                : esc_html($shop_label)
        ) . '</p>';
        $html .= '<p>' . sprintf(
            /* translators: %s: linked AVV URL */
            esc_html__('A %s is in place between us and Orbance.', 'orbance'),
            $this->format_privacy_policy_link(
                $orbance_avv_url,
                __('Orbance data processing agreement (DPA)', 'orbance')
            )
        ) . '</p>';
        $html .= '<p>' . sprintf(
            /* translators: %s: linked privacy policy URL */
            esc_html__('Privacy policy of Orbance as platform operator: %s', 'orbance'),
            $this->format_privacy_policy_link(
                $orbance_privacy_url,
                __('Orbance privacy policy', 'orbance')
            )
        ) . '</p>';
        $html .= '<p>' . sprintf(
            /* translators: %s: linked Wiedenroth URL */
            esc_html__('Operator of the Orbance platform: %s', 'orbance'),
            $this->format_privacy_policy_link(
                $wiedenroth_url,
                __('Wiedenroth Technologies GmbH', 'orbance')
            )
        ) . '</p>';

        $html .= '<h3>' . esc_html__('4. Cookies and embedded content', 'orbance') . '</h3>';
        $html .= '<p>' . sprintf(
            /* translators: %s: linked Orbance privacy policy */
            esc_html__('The plugin embeds Orbance ticket shop content via iframe or overlay. Technically necessary cookies or similar storage may be set to enable sessions, carts or payments. Please also see the %s.', 'orbance'),
            $this->format_privacy_policy_link(
                $orbance_privacy_url,
                __('Orbance privacy policy', 'orbance')
            )
        ) . '</p>';

        $html .= '<h3>' . esc_html__('5. Storage period', 'orbance') . '</h3>';
        $html .= '<p>' . esc_html__('Booking and invoice data are stored for the statutory retention period and then deleted, unless other legitimate interests require longer storage.', 'orbance') . '</p>';

        $html .= '<h3>' . esc_html__('6. Your rights', 'orbance') . '</h3>';
        $html .= '<p>' . esc_html__('You have the right to access, rectification, erasure, restriction of processing, data portability and to object to processing. You may lodge a complaint with a data protection supervisory authority.', 'orbance') . '</p>';

        $html .= '<h3>' . esc_html__('7. Contact', 'orbance') . '</h3>';
        $html .= '<p>' . sprintf(
            /* translators: %s: website operator name */
            esc_html__('The controller for data processing in connection with ticket sales on our website is %s. Please see our legal notice for contact details.', 'orbance'),
            esc_html($site_name)
        ) . '</p>';
        $html .= '<p>' . sprintf(
            /* translators: %s: linked Orbance legal notice URL */
            esc_html__('Orbance legal notice (platform): %s', 'orbance'),
            $this->format_privacy_policy_link(
                $orbance_legal_notice_url,
                __('Orbance legal notice', 'orbance')
            )
        ) . '</p>';

        return $html;
    }

    /**
     * Plain-Text-Fallback für Zwischenablage ohne HTML-Unterstützung.
     *
     * @return string
     */
    public function get_privacy_policy_template_plain() {
        $settings = $this->plugin->get_settings();
        $site_name = get_bloginfo('name');
        $site_url = home_url('/');
        $provider_name = $settings['provider_name'] !== ''
            ? $settings['provider_name']
            : ($settings['provider_short_name'] !== '' ? $settings['provider_short_name'] : __('[Name of the organizer / ticket provider]', 'orbance'));
        $shop_url = $this->plugin->get_shop_base_url();
        $orbance_privacy_url = 'https://orbance.com/policies/privacy';
        $orbance_avv_url = 'https://orbance.com/policies/avv';
        $orbance_legal_notice_url = 'https://orbance.com/policies/legal-notice';
        $wiedenroth_url = 'https://wiedenroth.tech';

        $lines = array(
            __('Privacy notice for ticket sales via Orbance', 'orbance'),
            '',
            sprintf(
                /* translators: 1: website name, 2: website URL */
                __('We use the WordPress plugin “Orbance” on our website %1$s (%2$s) to display events and sell tickets.', 'orbance'),
                $site_name,
                $site_url
            ),
            sprintf(
                /* translators: %s: provider or organizer name */
                __('The organizer or provider of the ticket system is %s.', 'orbance'),
                $provider_name
            ),
            '',
            __('1. Scope of processing', 'orbance'),
            __('When our event pages are opened (e.g. /events, /event/{slug}), event content (text, images, dates, prices) is loaded from Orbance servers and embedded into our website. When tickets are booked, personal data is collected in the booking form (e.g. name, email address, invoice address if applicable, and other booking details) and processed via the Orbance platform to complete the booking.', 'orbance'),
            '',
            __('2. Legal basis', 'orbance'),
            __('Processing takes place to carry out pre-contractual measures and to fulfill the ticket purchase contract (Art. 6(1)(b) GDPR) and, where required, to protect legitimate interests in secure, functioning ticket sales (Art. 6(1)(f) GDPR).', 'orbance'),
            '',
            __('3. Recipients and data processing', 'orbance'),
            sprintf(
                /* translators: 1: provider name, 2: shop URL or placeholder */
                __('The collected booking data is transferred to %1$s as part of ticket sales and processed via the Orbance platform (hosting, payments, ticket shop). Ticket shop: %2$s', 'orbance'),
                $provider_name,
                $shop_url !== '' ? $shop_url : __('[Shop URL after connecting to Orbance]', 'orbance')
            ),
            sprintf(
                /* translators: %s: AVV URL */
                __('Orbance data processing agreement (DPA): %s', 'orbance'),
                $orbance_avv_url
            ),
            sprintf(
                /* translators: %s: privacy policy URL */
                __('Orbance privacy policy: %s', 'orbance'),
                $orbance_privacy_url
            ),
            sprintf(
                /* translators: %s: Wiedenroth URL */
                __('Operator of the Orbance platform: Wiedenroth Technologies GmbH – %s', 'orbance'),
                $wiedenroth_url
            ),
            '',
            __('4. Cookies and embedded content', 'orbance'),
            sprintf(
                /* translators: %s: Orbance privacy URL */
                __('The plugin embeds Orbance ticket shop content via iframe or overlay. Technically necessary cookies or similar storage may be set to enable sessions, carts or payments. Details: %s', 'orbance'),
                $orbance_privacy_url
            ),
            '',
            __('5. Storage period', 'orbance'),
            __('Booking and invoice data are stored for the statutory retention period and then deleted, unless other legitimate interests require longer storage.', 'orbance'),
            '',
            __('6. Your rights', 'orbance'),
            __('You have the right to access, rectification, erasure, restriction of processing, data portability and to object to processing. You may lodge a complaint with a data protection supervisory authority.', 'orbance'),
            '',
            __('7. Contact', 'orbance'),
            sprintf(
                /* translators: %s: website operator name */
                __('The controller for data processing in connection with ticket sales on our website is %s. Please see our legal notice for contact details.', 'orbance'),
                $site_name
            ),
            sprintf(
                /* translators: %s: Orbance legal notice URL */
                __('Orbance legal notice (platform): %s', 'orbance'),
                $orbance_legal_notice_url
            ),
        );

        return implode("\n", $lines);
    }

    /** @deprecated 1.0.2 Alias für get_privacy_policy_template_plain(). */
    public function get_privacy_policy_template() {
        return $this->get_privacy_policy_template_plain();
    }

    /**
     * Validiert eine Hex-Farbe (#RGB oder #RRGGBB).
     *
     * @param string $value
     * @return string
     */
    private function sanitize_hex_color($value) {
        $value = sanitize_text_field($value);

        if ($value === '') {
            return '';
        }

        if (preg_match('/^#([a-fA-F0-9]{3}|[a-fA-F0-9]{6})$/', $value)) {
            return $value;
        }

        return '';
    }

    /**
     * Validiert eine Basis-URL (http/https, ohne trailing slash).
     *
     * @param string $value
     * @return string
     */
    private function sanitize_base_url($value) {
        $value = trim(sanitize_text_field($value));

        if ($value === '') {
            return '';
        }

        $url = esc_url_raw($value, array('http', 'https'));

        if ($url === '') {
            return '';
        }

        return untrailingslashit($url);
    }

    /**
     * Line-Art-Icon für Admin-Kacheln (SVG, stroke).
     *
     * @param string $name
     * @return string
     */
    public static function admin_icon($name) {
        $icons = array(
            'dashboard' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
            'list'      => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>',
            'plus'      => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v8M8 12h8"/></svg>',
            'calendar'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 11h18"/></svg>',
            'help'      => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 4.1 1.9c-.7.6-1.6 1-1.6 2.1"/><path d="M12 17h.01"/></svg>',
            'support'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8 10h8M8 14h5"/><path d="M21 12a9 9 0 0 1-13.5 7.8L3 21l1.4-4.2A9 9 0 1 1 21 12z"/></svg>',
            'settings'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9c.3.7.9 1.2 1.6 1.4H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/></svg>',
            'privacy'   => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v6c0 4.5 3.1 8.1 7 9 3.9-.9 7-4.5 7-9V6l-7-3z"/></svg>',
            'user'      => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.5"/><path d="M5 19a7 7 0 0 1 14 0"/><path d="M19 8v4M21 10h-4"/></svg>',
            'globe'     => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c2.5 3 3.5 6 3.5 9s-1 6-3.5 9c-2.5-3-3.5-6-3.5-9s1-6 3.5-9z"/></svg>',
            'external'  => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17 17 7"/><path d="M10 7h7v7"/></svg>',
        );

        return isset($icons[$name]) ? $icons[$name] : '';
    }
}
