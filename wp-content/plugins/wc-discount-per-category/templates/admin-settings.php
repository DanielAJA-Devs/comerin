<?php
if (!defined('ABSPATH')) {
    exit;
}

// Obtener configuraciones guardadas
$quantity_discounts = get_option('mpd_quantity_discounts', array());
$total_price_discounts = get_option('mpd_total_price_discounts', array());
$selected_categories = get_option('mpd_categories', array());

// Obtener todas las categorías de WooCommerce
$product_categories = get_terms(array(
    'taxonomy' => 'product_cat',
    'hide_empty' => false,
));
?>

<div class="wrap mpd-settings-wrap">
    <h1><?php echo esc_html__('Configuración de Descuentos', 'mi-plugin-descuentos'); ?></h1>
    
    <?php settings_errors(); ?>
    
    <form method="post" action="options.php">
        <?php settings_fields('mpd_settings'); ?>
        
        <!-- Sección de Descuentos por Cantidad -->
        <div class="mpd-settings-section">
            <h2 class="mpd-settings-title"><?php echo esc_html__('Descuentos por Cantidad', 'mi-plugin-descuentos'); ?></h2>
            
            <div id="quantity-discounts-container">
                <?php 
                if (!empty($quantity_discounts)) {
                    foreach ($quantity_discounts as $index => $discount) { ?>
                        <div class="mpd-form-row quantity-discount-row">
                            <label><?php echo esc_html__('Cantidad mínima:', 'mi-plugin-descuentos'); ?></label>
                            <input type="number" 
                                name="mpd_quantity_discounts[<?php echo $index; ?>][min_quantity]" 
                                value="<?php echo esc_attr($discount['min_quantity']); ?>" 
                                min="1">
                            
                            <label><?php echo esc_html__('Porcentaje de descuento:', 'mi-plugin-descuentos'); ?></label>
                            <input type="number" 
                                name="mpd_quantity_discounts[<?php echo $index; ?>][percentage]" 
                                value="<?php echo esc_attr($discount['percentage']); ?>" 
                                min="0" 
                                max="100">
                            
                            <button type="button" class="button remove-discount"><?php echo esc_html__('Eliminar', 'mi-plugin-descuentos'); ?></button>
                        </div>
                    <?php }
                } ?>
            </div>
            
            <button type="button" class="button add-quantity-discount">
                <?php echo esc_html__('Añadir Descuento por Cantidad', 'mi-plugin-descuentos'); ?>
            </button>
        </div>
        
        <!-- Sección de Descuentos por Precio Total -->
        <div class="mpd-settings-section">
            <h2 class="mpd-settings-title"><?php echo esc_html__('Descuentos por Precio Total', 'mi-plugin-descuentos'); ?></h2>
            
            <div id="total-price-discounts-container">
                <?php 
                if (!empty($total_price_discounts)) {
                    foreach ($total_price_discounts as $index => $discount) { ?>
                        <div class="mpd-form-row total-price-discount-row">
                            <label><?php echo esc_html__('Precio total mínimo:', 'mi-plugin-descuentos'); ?></label>
                            <input type="number" 
                                name="mpd_total_price_discounts[<?php echo $index; ?>][min_total]" 
                                value="<?php echo esc_attr($discount['min_total']); ?>" 
                                min="0" 
                                step="0.01">
                            
                            <label><?php echo esc_html__('Porcentaje de descuento:', 'mi-plugin-descuentos'); ?></label>
                            <input type="number" 
                                name="mpd_total_price_discounts[<?php echo $index; ?>][percentage]" 
                                value="<?php echo esc_attr($discount['percentage']); ?>" 
                                min="0" 
                                max="100">
                            
                            <button type="button" class="button remove-discount"><?php echo esc_html__('Eliminar', 'mi-plugin-descuentos'); ?></button>
                        </div>
                    <?php }
                } ?>
            </div>
            
            <button type="button" class="button add-total-price-discount">
                <?php echo esc_html__('Añadir Descuento por Precio Total', 'mi-plugin-descuentos'); ?>
            </button>
        </div>
        
        <!-- Sección de Categorías -->
        <div class="mpd-settings-section">
            <h2 class="mpd-settings-title"><?php echo esc_html__('Categorías Aplicables', 'mi-plugin-descuentos'); ?></h2>
            
            <div class="mpd-form-row">
                <p class="description">
                    <?php echo esc_html__('Selecciona las categorías donde se aplicarán los descuentos. Si no seleccionas ninguna, se aplicarán a todas.', 'mi-plugin-descuentos'); ?>
                </p>
                
                <?php foreach ($product_categories as $category) : ?>
                    <label class="category-checkbox">
                        <input type="checkbox" 
                            name="mpd_categories[]" 
                            value="<?php echo esc_attr($category->term_id); ?>"
                            <?php checked(in_array($category->term_id, $selected_categories)); ?>>
                        <?php echo esc_html($category->name); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>
        
        <?php submit_button(); ?>
    </form>
</div>

<script type="text/javascript">
jQuery(document).ready(function($) {
    // Añadir nuevo descuento por cantidad
    $('.add-quantity-discount').on('click', function() {
        var index = $('.quantity-discount-row').length;
        var template = `
            <div class="mpd-form-row quantity-discount-row">
                <label><?php echo esc_html__('Cantidad mínima:', 'mi-plugin-descuentos'); ?></label>
                <input type="number" name="mpd_quantity_discounts[${index}][min_quantity]" min="1">
                
                <label><?php echo esc_html__('Porcentaje de descuento:', 'mi-plugin-descuentos'); ?></label>
                <input type="number" name="mpd_quantity_discounts[${index}][percentage]" min="0" max="100">
                
                <button type="button" class="button remove-discount"><?php echo esc_html__('Eliminar', 'mi-plugin-descuentos'); ?></button>
            </div>
        `;
        $('#quantity-discounts-container').append(template);
    });
    
    // Añadir nuevo descuento por precio total
    $('.add-total-price-discount').on('click', function() {
        var index = $('.total-price-discount-row').length;
        var template = `
            <div class="mpd-form-row total-price-discount-row">
                <label><?php echo esc_html__('Precio total mínimo:', 'mi-plugin-descuentos'); ?></label>
                <input type="number" name="mpd_total_price_discounts[${index}][min_total]" min="0" step="0.01">
                
                <label><?php echo esc_html__('Porcentaje de descuento:', 'mi-plugin-descuentos'); ?></label>
                <input type="number" name="mpd_total_price_discounts[${index}][percentage]" min="0" max="100">
                
                <button type="button" class="button remove-discount"><?php echo esc_html__('Eliminar', 'mi-plugin-descuentos'); ?></button>
            </div>
        `;
        $('#total-price-discounts-container').append(template);
    });
    
    // Eliminar descuento
    $(document).on('click', '.remove-discount', function() {
        $(this).closest('.mpd-form-row').remove();
    });
});
</script> 