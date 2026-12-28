<?php
/**
 * Theme-integrierte Embed-Seite für den Orbance Ticket-Shop.
 *
 * Nutzt get_header()/get_footer() des aktiven Themes.
 * Kontext kommt aus Orbance_Router::get_embed_context().
 */

if (!defined('ABSPATH')) {
    exit;
}


/**
 * phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
 * Variables are provided by the including scope (template include).
 */
$context = orbance()->router()->get_embed_context();

if (!$context || empty($context['iframe_url'])) {
    return;
}

get_header();
?>
<main id="orbance-embed" class="orbance-embed-main" aria-label="<?php echo esc_attr($context['page_title']); ?>">
    <?php
    $embed_html = orbance()->embed()->render_booking_embed_mount(
        $context['iframe_url'],
        $context['page_title'],
        array(
            'fill' => true,
        )
    );
    echo $embed_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- helper returns escaped HTML.
    ?>
</main>
<?php
do_action('orbance_embed_after_iframe');
get_footer();
