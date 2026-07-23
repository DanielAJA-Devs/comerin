<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCDPC_Admin_Settings {
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Configuración de Descuentos', 'wc-discount-per-category'),
            __('Descuentos', 'wc-discount-per-category'),
            'manage_options',
            'wcdpc-settings',
            array($this, 'settings_page'),
            'dashicons-tag',
            56
        );
    }

    public function register_settings() {
        register_setting('wcdpc_settings', 'wcdpc_total_price_discounts', array(
            'sanitize_callback' => array($this, 'validate_total_price_settings')
        ));
    }

    /**
     * Renderiza la página de configuración
     */
    public function settings_page() {
        // Verificar permisos
        if (!current_user_can('manage_options')) {
            return;
        }

        // Obtener configuraciones guardadas
        $total_price_discounts = get_option('wcdpc_total_price_discounts', array());

        // Obtener todas las categorías de WooCommerce en orden jerárquico
        $product_categories = $this->get_hierarchical_categories();

        ?>
        <div class="wrap wcdpc-settings-wrap">
            <h1><?php echo esc_html__('Configuración de Descuentos', 'wc-discount-per-category'); ?></h1>
            
            <?php settings_errors(); ?>
            
            <form method="post" action="options.php">
                <?php settings_fields('wcdpc_settings'); ?>
                
                <!-- Sección de Descuentos por Precio Total -->
                <div class="wcdpc-settings-section">
                    <h2 class="wcdpc-settings-title"><?php echo esc_html__('Descuentos por Precio Total', 'wc-discount-per-category'); ?></h2>
                    <p class="description">
                        <?php echo esc_html__('Configure los rangos de descuento por precio total y las categorías aplicables.', 'wc-discount-per-category'); ?>
                    </p>
                    
                    <div id="total-price-discounts-container">
                        <?php 
                        if (!empty($total_price_discounts)) {
                            foreach ($total_price_discounts as $index => $discount) { 
                                $admin_instance = $this; // Pasar la instancia para usar en el template
                                include(WCDPC_PLUGIN_PATH . 'templates/discount-row.php');
                            }
                        } 
                        ?>
                    </div>
                    
                    <button type="button" class="button add-total-price-discount">
                        <?php echo esc_html__('Añadir Rango de Descuento', 'wc-discount-per-category'); ?>
                    </button>
                </div>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    public function validate_total_price_settings($input) {
        try {
            $validated = array();
            
            if (is_array($input)) {
                foreach ($input as $discount) {
                    if (!empty($discount['min_total']) && !empty($discount['percentage'])) {
                        $validated[] = array(
                            'min_total' => max(0, floatval($discount['min_total'])),
                            'max_total' => !empty($discount['max_total']) ? floatval($discount['max_total']) : '',
                            'percentage' => min(100, max(0, floatval($discount['percentage']))),
                            'categories' => isset($discount['categories']) ? array_map('absint', $discount['categories']) : array()
                        );
                    }
                }
            }
            
            // Ordenar los descuentos por precio mínimo
            usort($validated, function($a, $b) {
                return $a['min_total'] - $b['min_total'];
            });
            
            return $validated;
        } catch (Exception $e) {
            add_settings_error(
                'wcdpc_settings',
                'validation_error',
                __('Error validating total price settings:', 'wc-discount-per-category') . ' ' . $e->getMessage()
            );
            return get_option('wcdpc_total_price_discounts', array());
        }
    }

    // Añadir función de debug temporal
    public function debug_saved_discounts() {
        $total_price_discounts = get_option('wcdpc_total_price_discounts', array());

    }

    /**
     * Obtener categorías en orden jerárquico como WordPress
     */
    private function get_hierarchical_categories() {
        // Obtener todas las categorías
        $terms = get_terms(array(
            'taxonomy' => 'product_cat',
            'hide_empty' => false,
            'orderby' => 'menu_order',
            'order' => 'ASC'
        ));

        if (is_wp_error($terms) || empty($terms)) {
            return array();
        }

        // Organizar en estructura jerárquica
        return $this->build_category_tree($terms, 0, 0);
    }

    /**
     * Construir árbol de categorías recursivamente
     */
    private function build_category_tree($terms, $parent_id = 0, $level = 0) {
        $tree = array();
        
        foreach ($terms as $term) {
            if ($term->parent == $parent_id) {
                // Añadir información de nivel para la indentación
                $term->level = $level;
                $tree[] = $term;
                
                // Buscar hijos recursivamente
                $children = $this->build_category_tree($terms, $term->term_id, $level + 1);
                $tree = array_merge($tree, $children);
            }
        }
        
        return $tree;
    }

    /**
     * Verificar si una categoría tiene hijos
     */
    public function category_has_children($categories, $parent_id) {
        foreach ($categories as $category) {
            if ($category->parent == $parent_id) {
                return true;
            }
        }
        return false;
    }
} 