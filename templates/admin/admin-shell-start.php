<?php
/**
 * Gemeinsamer Admin-Header für Orbance-Plugin-Seiten.
 *
 * Erwartet Variablen aus Orbance_Settings::render_admin_page().
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Variables are provided by the including scope (template include).
 */
// phpcs:disable WordPress.Security.NonceVerification.Recommended
$show_connected_notice = isset($_GET['orbance_connected']);
$show_disconnected_notice = isset($_GET['orbance_disconnected']);
$show_dev_left_notice = isset($_GET['orbance_dev_left']);
$error_code = isset($_GET['orbance_error']) ? sanitize_text_field(wp_unslash($_GET['orbance_error'])) : '';
// phpcs:enable WordPress.Security.NonceVerification.Recommended

if (!isset($ui) || !$ui instanceof Orbance_Wt_Admin_Ui) {
    echo '<div class="wrap"><div class="notice notice-error"><p>';
    esc_html_e('Admin templates are missing or unreadable. Please reinstall the plugin completely.', 'orbance');
    echo '</p></div></div>';
    return;
}

$admin_tabs = array(
    Orbance_Settings::PAGE_OVERVIEW => array(
        'label' => __('Overview', 'orbance'),
        'url'   => $overview_url,
    ),
    Orbance_Settings::PAGE_SETTINGS => array(
        'label' => __('Settings', 'orbance'),
        'url'   => $settings_url,
    ),
    Orbance_Settings::PAGE_PRIVACY  => array(
        'label' => __('Privacy', 'orbance'),
        'url'   => $privacy_url,
    ),
);
?>
<div class="wrap <?php echo esc_attr($ui->cls('app')); ?>">
    <div class="wp-header-end"></div>
    <header class="<?php echo esc_attr($ui->cls('header')); ?>">
        <div class="<?php echo esc_attr($ui->cls('header__titles')); ?>">
            <h1 class="<?php echo esc_attr($ui->cls('title')); ?>">
                <a href="https://orbance.com" target="_blank" rel="noopener noreferrer">
                    <img
                        class="<?php echo esc_attr($ui->cls('header__logo')); ?>"
                        src="<?php echo esc_url(ORBANCE_URL . 'assets/images/orbance-logo-long.png'); ?>"
                        alt="<?php esc_attr_e('Orbance', 'orbance'); ?>"
                        width="180"
                        height="32"
                    />
                </a>
            </h1>
        </div>
        <div class="<?php echo esc_attr($ui->cls('header__actions')); ?>">
            <?php $ui->inbox(); ?>
        </div>
    </header>

    <nav class="<?php echo esc_attr($ui->cls('tabs')); ?>" aria-label="<?php esc_attr_e('Orbance', 'orbance'); ?>">
        <?php foreach ($admin_tabs as $tab_slug => $tab) : ?>
            <a
                class="<?php echo esc_attr($ui->cls('tab', $current_admin_page === $tab_slug ? 'active' : '')); ?>"
                href="<?php echo esc_url($tab['url']); ?>"
                <?php echo $current_admin_page === $tab_slug ? 'aria-current="page"' : ''; ?>
            ><?php echo esc_html($tab['label']); ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="<?php echo esc_attr($ui->cls('content')); ?>">
        <?php if ($show_dev_left_notice) : ?>
            <?php $ui->notice('success', __('Development mode turned off.', 'orbance')); ?>
        <?php endif; ?>
        <?php if ($show_connected_notice) : ?>
            <?php $ui->notice('success', __('Connected to Orbance.', 'orbance')); ?>
        <?php endif; ?>
        <?php if ($show_disconnected_notice) : ?>
            <?php $ui->notice('warning', __('Disconnected.', 'orbance')); ?>
        <?php endif; ?>
        <?php if ($error_code !== '') : ?>
            <?php
            if ($error_code === 'exchange_failed') {
                $ui->notice('error', __('The connection failed (code exchange). Please try again.', 'orbance'));
            } elseif ($error_code === 'invalid_state') {
                $ui->notice('error', __('Invalid security token (state). Please start the connection again.', 'orbance'));
            } elseif ($error_code === 'missing_params') {
                $ui->notice('error', __('Callback without code or state. Please start the connection again.', 'orbance'));
            } else {
                $ui->notice('error', __('The connection failed. Please try again.', 'orbance'));
            }
            ?>
        <?php endif; ?>
