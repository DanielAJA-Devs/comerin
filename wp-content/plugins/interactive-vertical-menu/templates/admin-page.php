<?php
if (!defined('ABSPATH')) {
    exit;
}

// Save settings
if (isset($_POST['ivm_save_settings']) && check_admin_referer('ivm_settings_nonce')) {
    $options = array(
        'menu_id' => sanitize_text_field($_POST['menu_id']),
        'theme' => sanitize_text_field($_POST['theme']),
        'animation_speed' => absint($_POST['animation_speed']),
        'colors' => array(
            'background' => sanitize_hex_color($_POST['background_color']),
            'text' => sanitize_hex_color($_POST['text_color']),
            'hover' => sanitize_hex_color($_POST['hover_color'])
        ),
        'button_text' => sanitize_text_field($_POST['button_text']),
        'button_icon' => esc_url_raw($_POST['button_icon'])
    );
    
    update_option('ivm_options', $options);
    echo '<div class="notice notice-success"><p>' . __('Settings saved successfully!', 'interactive-vertical-menu') . '</p></div>';
}

// Get current settings
$options = get_option('ivm_options', array());
$menus = wp_get_nav_menus();
?>

<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <form method="post" action="" enctype="multipart/form-data">
        <?php wp_nonce_field('ivm_settings_nonce'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="menu_id"><?php _e('Default Menu', 'interactive-vertical-menu'); ?></label>
                </th>
                <td>
                    <select name="menu_id" id="menu_id">
                        <option value=""><?php _e('Select a menu', 'interactive-vertical-menu'); ?></option>
                        <?php foreach ($menus as $menu): ?>
                            <option value="<?php echo esc_attr($menu->term_id); ?>" <?php selected($options['menu_id'], $menu->term_id); ?>>
                                <?php echo esc_html($menu->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description"><?php _e('Select the default menu to display when using the shortcode without specifying a menu.', 'interactive-vertical-menu'); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="theme"><?php _e('Default Theme', 'interactive-vertical-menu'); ?></label>
                </th>
                <td>
                    <select name="theme" id="theme">
                        <option value="default" <?php selected($options['theme'], 'default'); ?>><?php _e('Default', 'interactive-vertical-menu'); ?></option>
                        <option value="dark" <?php selected($options['theme'], 'dark'); ?>><?php _e('Dark', 'interactive-vertical-menu'); ?></option>
                    </select>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="animation_speed"><?php _e('Animation Speed', 'interactive-vertical-menu'); ?></label>
                </th>
                <td>
                    <input type="number" name="animation_speed" id="animation_speed" value="<?php echo esc_attr($options['animation_speed']); ?>" min="0" max="1000" step="50">
                    <p class="description"><?php _e('Animation speed in milliseconds (0-1000).', 'interactive-vertical-menu'); ?></p>
                </td>
            </tr>
            
            <tr>
                <th scope="row"><?php _e('Colors', 'interactive-vertical-menu'); ?></th>
                <td>
                    <p>
                        <label>
                            <span><?php _e('Background Color', 'interactive-vertical-menu'); ?></span><br>
                            <input type="color" name="background_color" value="<?php echo esc_attr($options['colors']['background']); ?>">
                        </label>
                    </p>
                    <p>
                        <label>
                            <span><?php _e('Text Color', 'interactive-vertical-menu'); ?></span><br>
                            <input type="color" name="text_color" value="<?php echo esc_attr($options['colors']['text']); ?>">
                        </label>
                    </p>
                    <p>
                        <label>
                            <span><?php _e('Hover Background Color', 'interactive-vertical-menu'); ?></span><br>
                            <input type="color" name="hover_color" value="<?php echo esc_attr($options['colors']['hover']); ?>">
                        </label>
                    </p>
                </td>
            </tr>
            
            <tr>
                <th scope="row">
                    <label for="button_text"><?php _e('Texto del Botón', 'interactive-vertical-menu'); ?></label>
                </th>
                <td>
                    <input type="text" name="button_text" id="button_text" 
                        value="<?php echo esc_attr($options['button_text'] ?? 'Menú'); ?>" class="regular-text">
                    <p class="description"><?php _e('Texto que se mostrará en el botón del menú.', 'interactive-vertical-menu'); ?></p>
                </td>
            </tr>

            <tr>
                <th scope="row">
                    <label for="button_icon"><?php _e('Icono del Botón', 'interactive-vertical-menu'); ?></label>
                </th>
                <td>
                    <div class="button-icon-upload">
                        <input type="hidden" name="button_icon" id="button_icon" 
                            value="<?php echo esc_attr($options['button_icon'] ?? ''); ?>">
                        <img src="<?php echo esc_url($options['button_icon'] ?? ''); ?>" 
                            style="max-width: 100px; <?php echo empty($options['button_icon']) ? 'display: none;' : ''; ?>">
                        <button type="button" class="button upload-icon-button">
                            <?php _e('Subir Icono SVG', 'interactive-vertical-menu'); ?>
                        </button>
                        <button type="button" class="button remove-icon-button" 
                            style="<?php echo empty($options['button_icon']) ? 'display: none;' : ''; ?>">
                            <?php _e('Eliminar Icono', 'interactive-vertical-menu'); ?>
                        </button>
                    </div>
                    <p class="description"><?php _e('Sube un icono SVG para mostrar junto al texto del botón.', 'interactive-vertical-menu'); ?></p>
                </td>
            </tr>
        </table>
        
        <h2><?php _e('Usage Instructions', 'interactive-vertical-menu'); ?></h2>
        <div class="ivm-usage-instructions">
            <p><?php _e('To display the interactive vertical menu in your content, use the following shortcode:', 'interactive-vertical-menu'); ?></p>
            <code>[interactive_vertical_menu]</code>
            
            <p><?php _e('You can also specify a different menu and theme:', 'interactive-vertical-menu'); ?></p>
            <code>[interactive_vertical_menu menu="2" theme="dark"]</code>
            
            <p><?php _e('If you\'re using Elementor, you can find the "Interactive Vertical Menu" widget in the widget panel.', 'interactive-vertical-menu'); ?></p>
        </div>
        
        <p class="submit">
            <input type="submit" name="ivm_save_settings" class="button button-primary" value="<?php _e('Save Settings', 'interactive-vertical-menu'); ?>">
        </p>
    </form>
</div>

<style>
.ivm-usage-instructions {
    background: #fff;
    padding: 20px;
    border: 1px solid #ccd0d4;
    border-radius: 4px;
    margin: 20px 0;
}

.ivm-usage-instructions code {
    display: block;
    padding: 10px;
    margin: 10px 0;
    background: #f0f0f1;
}
</style>

<script type="text/javascript">
jQuery(document).ready(function($) {
    $('.upload-icon-button').on('click', function(e) {
        e.preventDefault();
        
        // Crear una nueva instancia del selector de medios
        const mediaUploader = wp.media({
            title: '<?php _e('Seleccionar o Subir Icono', 'interactive-vertical-menu'); ?>',
            button: {
                text: '<?php _e('Usar este icono', 'interactive-vertical-menu'); ?>'
            },
            multiple: false,
            library: {
                type: ['image/svg+xml', 'image/svg'] // Solo permitir SVG
            }
        });
        
        mediaUploader.on('select', function() {
            var attachment = mediaUploader.state().get('selection').first().toJSON();
            $('#button_icon').val(attachment.url);
            $('.button-icon-upload img').attr('src', attachment.url).show();
            $('.remove-icon-button').show();
            
            // Cerrar y limpiar la instancia del media frame
            mediaUploader.close();
        });
        
        mediaUploader.open();
    });
    
    $('.remove-icon-button').on('click', function(e) {
        e.preventDefault();
        $('#button_icon').val('');
        $('.button-icon-upload img').attr('src', '').hide();
        $(this).hide();
    });
});
</script>
