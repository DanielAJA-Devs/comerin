<?php
if (!defined('ABSPATH')) {
    exit;
}

// Get menu settings
$options = get_option('ivm_options', array());

// Get menu ID from shortcode or default settings
$menu_id = !empty($atts['menu']) ? $atts['menu'] : $options['menu_id'];

// Get theme from shortcode or default settings
$theme = !empty($atts['theme']) ? $atts['theme'] : $options['theme'];

// Prepare button text and icon
$button_text = !empty($options['button_text']) ? $options['button_text'] : __('Menú', 'interactive-vertical-menu');
$button_icon = !empty($options['button_icon']) ? $options['button_icon'] : '';

// Verificar si el menú existe
$menu_exists = false;
if (is_numeric($menu_id)) {
    $menu_exists = wp_get_nav_menu_object($menu_id) !== false;
} else {
    $menu_exists = is_nav_menu($menu_id);
}

// Output the menu wrapper
?>
<div class="ivm-menu-wrapper">
    <button class="ivm-trigger-button">
        <?php if ($button_icon): ?>
            <img src="<?php echo esc_url($button_icon); ?>" alt="" class="ivm-trigger-icon">
        <?php endif; ?>
        <span class="ivm-trigger-text"><?php echo esc_html($button_text); ?></span>
        <span class="ivm-trigger-arrow"></span>
    </button>

    <nav class="ivm-container<?php echo !empty($theme) && $theme !== 'default' ? ' ivm-theme-' . esc_attr($theme) : ''; ?>">
        <?php if ($menu_exists): ?>
            <div class="ivm-menu-level">
                <div class="ivm-menu-title">
                    <?php _e('Nuestros productos', 'interactive-vertical-menu'); ?>
                </div>
                <?php
                wp_nav_menu(array(
                    'menu' => $menu_id,
                    'container' => false,
                    'menu_class' => 'ivm-menu',
                    'items_wrap' => '<ul id="%1$s" class="%2$s">%3$s</ul>',
                    'walker' => new Interactive_Vertical_Menu_Walker(),
                ));
                ?>
            </div>
        <?php else: ?>
            <div class="ivm-error">
                <?php _e('Por favor, seleccione un menú en la página de Menús de WordPress o en la configuración del plugin.', 'interactive-vertical-menu'); ?>
            </div>
        <?php endif; ?>
    </nav>
    <div class="ivm-overlay"></div>
</div>

<?php
// Output custom CSS from settings
if (!empty($options['colors'])) {
    $custom_css = sprintf(
        '.ivm-container .ivm-menu { background-color: %s; }
        .ivm-container .ivm-menu-link { color: %s; }
        .ivm-container .ivm-menu-link:hover { background-color: var(--e-global-color-6ee47d9); }',
        esc_attr($options['colors']['background']),
        esc_attr($options['colors']['text']),
        esc_attr($options['colors']['hover'])
    );
    echo '<style>' . $custom_css . '</style>';
}
?>
