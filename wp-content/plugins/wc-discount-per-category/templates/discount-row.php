<div class="wcdpc-form-row total-price-discount-row">
    <div class="price-range-inputs">
        <label><?php echo esc_html__('Desde:', 'wc-discount-per-category'); ?></label>
        <div class="price-input-wrapper">
            <span class="currency-symbol"><?php echo get_woocommerce_currency_symbol(); ?></span>
            <input type="number" 
                name="wcdpc_total_price_discounts[<?php echo $index; ?>][min_total]" 
                value="<?php echo esc_attr($discount['min_total']); ?>" 
                min="0" 
                step="0.01">
        </div>

        <label><?php echo esc_html__('Hasta:', 'wc-discount-per-category'); ?></label>
        <div class="price-input-wrapper">
            <span class="currency-symbol"><?php echo get_woocommerce_currency_symbol(); ?></span>
            <input type="number" 
                name="wcdpc_total_price_discounts[<?php echo $index; ?>][max_total]" 
                value="<?php echo !empty($discount['max_total']) ? esc_attr($discount['max_total']) : ''; ?>" 
                min="0" 
                step="0.01"
                placeholder="Sin límite">
        </div>
    </div>
    
    <div class="discount-input">
        <label><?php echo esc_html__('Descuento:', 'wc-discount-per-category'); ?></label>
        <div class="percentage-input-wrapper">
            <input type="number" 
                name="wcdpc_total_price_discounts[<?php echo $index; ?>][percentage]" 
                value="<?php echo esc_attr($discount['percentage']); ?>" 
                min="0" 
                max="100">
            <span class="percentage-symbol">%</span>
        </div>
    </div>

    <div class="discount-categories">
        <label><?php echo esc_html__('Aplicar a categorías:', 'wc-discount-per-category'); ?></label>
        <div class="categories-container hierarchical">
            <?php foreach ($product_categories as $category) : 
                $selected_categories = isset($discount['categories']) ? $discount['categories'] : array();
                $is_checked = in_array($category->term_id, $selected_categories);
                $indent_class = 'level-' . $category->level;
                $has_children = $admin_instance->category_has_children($product_categories, $category->term_id);
            ?>
                <label class="category-checkbox <?php echo esc_attr($indent_class); ?><?php echo $has_children ? ' has-children' : ''; ?>">
                    <input type="checkbox" 
                        name="wcdpc_total_price_discounts[<?php echo $index; ?>][categories][]" 
                        value="<?php echo esc_attr($category->term_id); ?>"
                        data-parent="<?php echo esc_attr($category->parent); ?>"
                        data-level="<?php echo esc_attr($category->level); ?>"
                        data-term-id="<?php echo esc_attr($category->term_id); ?>"
                        class="category-input<?php echo $has_children ? ' parent-category' : ''; ?>"
                        <?php checked($is_checked); ?>>
                    <span class="category-name">
                        <?php 
                        // Añadir indentación visual
                        echo str_repeat('— ', $category->level);
                        echo esc_html($category->name); 
                        ?>
                    </span>
                </label>
            <?php endforeach; ?>
        </div>
    </div>
    
    <button type="button" class="button remove-discount"><?php echo esc_html__('Eliminar', 'wc-discount-per-category'); ?></button>
</div> 