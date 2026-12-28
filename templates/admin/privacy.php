<?php
/**
 * Datenschutz: Disclaimer und Textbaustein für die Website-Datenschutzerklärung.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Variables are provided by the including scope (template include).
 */
?>

<?php
$privacy_check = (isset($privacy_check) && is_array($privacy_check)) ? $privacy_check : null;
$privacy_check_status = is_array($privacy_check) && isset($privacy_check['status'])
    ? (string) $privacy_check['status']
    : '';
$privacy_badge = 'warn';
$privacy_notice = 'warning';

if ($privacy_check_status === 'found') {
    $privacy_badge = 'ok';
    $privacy_notice = 'success';
} elseif ($privacy_check_status === 'partial') {
    $privacy_badge = 'warn';
    $privacy_notice = 'warning';
} elseif (in_array($privacy_check_status, array('missing', 'empty', 'missing_page'), true)) {
    $privacy_badge = 'off';
    $privacy_notice = 'error';
}
?>

<div class="<?php echo esc_attr($ui->cls('stack')); ?>">
    <?php if (is_array($privacy_check)) : ?>
    <div class="<?php echo esc_attr($ui->cls('notice', $privacy_notice)); ?>">
        <p class="<?php echo esc_attr($ui->cls('notice__title')); ?>"><?php esc_html_e('Check', 'orbance'); ?></p>
        <p>
            <?php $ui->badge($privacy_badge, (string) $privacy_check['message']); ?>
        </p>
        <?php if (!empty($privacy_check['detail'])) : ?>
            <p class="<?php echo esc_attr($ui->cls('notice__text')); ?>"><?php echo esc_html((string) $privacy_check['detail']); ?></p>
        <?php endif; ?>
        <?php if (!empty($privacy_check['total'])) : ?>
            <p class="<?php echo esc_attr($ui->cls('notice__text')); ?>">
                <?php
                printf(
                    /* translators: 1: matched count, 2: total count */
                    esc_html__('Detected: %1$d / %2$d markers', 'orbance'),
                    (int) $privacy_check['matched'],
                    (int) $privacy_check['total']
                );
                ?>
            </p>
        <?php endif; ?>
        <p class="<?php echo esc_attr($ui->cls('row', 'actions')); ?>">
            <?php if (!empty($privacy_check['edit_url'])) : ?>
                <a class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" href="<?php echo esc_url((string) $privacy_check['edit_url']); ?>">
                    <?php esc_html_e('Edit privacy policy', 'orbance'); ?>
                </a>
            <?php endif; ?>
            <?php if (!empty($privacy_check['page_url'])) : ?>
                <a class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" href="<?php echo esc_url((string) $privacy_check['page_url']); ?>" target="_blank" rel="noopener noreferrer">
                    <?php esc_html_e('View page', 'orbance'); ?>
                </a>
            <?php endif; ?>
            <?php if ($privacy_check_status === 'missing_page' && !empty($privacy_check['settings_url'])) : ?>
                <a class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" href="<?php echo esc_url((string) $privacy_check['settings_url']); ?>">
                    <?php esc_html_e('Open WordPress privacy settings', 'orbance'); ?>
                </a>
            <?php endif; ?>
            <a class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" href="<?php echo esc_url($privacy_url); ?>">
                <?php esc_html_e('Check again', 'orbance'); ?>
            </a>
        </p>
    </div>
    <?php endif; ?>

    <div class="<?php echo esc_attr($ui->cls('notice', 'warning')); ?>">
        <p class="<?php echo esc_attr($ui->cls('notice__title')); ?>"><?php esc_html_e('Note', 'orbance'); ?></p>
        <p class="<?php echo esc_attr($ui->cls('notice__text')); ?>">
            <?php esc_html_e('The following text is a non-binding snippet and is not legal advice. Adapt it to your website, organizer and actual data processing. Have the privacy policy legally reviewed if needed.', 'orbance'); ?>
        </p>
        <p class="<?php echo esc_attr($ui->cls('notice__text')); ?>">
            <?php esc_html_e('Add the section to your existing privacy policy (e.g. under “Ticket sales” or “Services used”). When copying, links are kept as clickable HTML – ideal for the WordPress editor.', 'orbance'); ?>
        </p>
        <?php if (!$connected) : ?>
            <p class="<?php echo esc_attr($ui->cls('notice__text')); ?>">
                <?php esc_html_e('Tip: after connecting to Orbance, the organizer name and shop URL are added to the text automatically.', 'orbance'); ?>
            </p>
        <?php endif; ?>
    </div>

    <div class="<?php echo esc_attr($ui->cls('card')); ?>">
        <div class="<?php echo esc_attr($ui->cls('privacy-toolbar')); ?>">
            <h2 class="<?php echo esc_attr($ui->cls('card__title')); ?>"><?php esc_html_e('Text snippet', 'orbance'); ?></h2>
            <button type="button" class="<?php echo esc_attr($ui->cls('btn', 'primary')); ?>" id="orbance-privacy-copy">
                <?php esc_html_e('Copy to clipboard', 'orbance'); ?>
            </button>
        </div>
        <div
            id="orbance-privacy-template"
            class="<?php echo esc_attr($ui->cls('privacy-template')); ?>"
            aria-label="<?php esc_attr_e('Privacy snippet', 'orbance'); ?>"
        ><?php echo $privacy_template_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- server-generated, escaped in builder. ?></div>
        <textarea id="orbance-privacy-template-plain" class="screen-reader-text" readonly aria-hidden="true"><?php echo esc_textarea($privacy_template_plain); ?></textarea>
        <p class="<?php echo esc_attr($ui->cls('privacy-copy-status')); ?>" id="orbance-privacy-copy-status" hidden>
            <?php esc_html_e('Text copied.', 'orbance'); ?>
        </p>
    </div>
</div>
