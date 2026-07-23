<?php
/**
 * Plugin Name: WooCommerce Cantidades por Caja
 * Description: Añade funcionalidad de cantidad por caja a productos simples y variaciones en WooCommerce, mostrando información en la página de producto y en el carrito.
 * Version: 1.0.0
 * Author: Samator79
 * Text Domain: wc-quantities-per-box
 */

if (!defined('ABSPATH')) {
    exit;
}

class WC_Quantities_Per_Box {
    public function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
    }

    public function init() {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }

        // Scripts y estilos
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));

        // Campos para producto simple y variable (en Inventario)
        add_action('woocommerce_product_options_inventory_product_data', array($this, 'add_simple_product_fields'));
        add_action('woocommerce_process_product_meta_simple', array($this, 'save_simple_product_fields'));
        add_action('woocommerce_process_product_meta_variable', array($this, 'save_simple_product_fields'));

        // Campos para cada variación
        add_action('woocommerce_product_after_variable_attributes', array($this, 'add_custom_variation_fields'), 10, 3);
        add_action('woocommerce_save_product_variation', array($this, 'save_custom_variation_fields'), 10, 2);

        // Añadir datos de variación al JSON
        add_filter('woocommerce_available_variation', array($this, 'add_custom_variation_data'));

        // Añadir datos a productos simples en el front-end
        add_action('woocommerce_before_add_to_cart_form', array($this, 'add_simple_product_data'));

        // Guardar datos en el carrito
        add_filter('woocommerce_add_cart_item_data', array($this, 'add_cart_item_data'), 10, 3);

        // Mostrar datos en el carrito
        add_filter('woocommerce_cart_item_name', array($this, 'display_box_quantity_in_cart'), 10, 3);

        // Añadir atributos data-* a los inputs de cantidad del carrito
        add_filter('woocommerce_cart_item_quantity', array($this, 'add_data_to_cart_quantity'), 10, 2);
    }

    public function add_simple_product_fields() {
        global $product_object;

        // Para productos simples y variables
        if (!$product_object || !($product_object->is_type('simple') || $product_object->is_type('variable'))) {
            return;
        }

        echo '<div class="options_group show_if_simple show_if_variable">';

        if ($product_object->is_type('simple')) {
            woocommerce_wp_checkbox(array(
                'id' => '_enable_box_quantity',
                'label' => __('Activar Cantidad por Caja', 'wc-quantities-per-box'),
                'description' => __('Activar la venta por cajas para este producto', 'wc-quantities-per-box')
            ));

            woocommerce_wp_text_input(array(
                'id' => '_units_per_box',
                'label' => __('Unidades por Caja', 'wc-quantities-per-box'),
                'type' => 'number',
                'custom_attributes' => array(
                    'step' => '1',
                    'min' => '1'
                ),
                'desc_tip' => true,
                'description' => __('Número de unidades por caja para este producto simple', 'wc-quantities-per-box')
            ));
        }

        // Campos de texto para ambos tipos de producto
        woocommerce_wp_text_input(array(
            'id' => '_box_unit_singular',
            'label' => __('Texto unidad (singular)', 'wc-quantities-per-box'),
            'placeholder' => __('ej: caja', 'wc-quantities-per-box'),
            'desc_tip' => true,
            'description' => __('Texto para una unidad (ej: caja)', 'wc-quantities-per-box')
        ));

        woocommerce_wp_text_input(array(
            'id' => '_box_unit_plural',
            'label' => __('Texto unidad (plural)', 'wc-quantities-per-box'),
            'placeholder' => __('ej: cajas', 'wc-quantities-per-box'),
            'desc_tip' => true,
            'description' => __('Texto para múltiples unidades (ej: cajas)', 'wc-quantities-per-box')
        ));

        echo '</div>';
    }

    public function save_simple_product_fields($post_id) {
        $enable_box_quantity = isset($_POST['_enable_box_quantity']) ? 'yes' : 'no';
        update_post_meta($post_id, '_enable_box_quantity', $enable_box_quantity);

        if (isset($_POST['_units_per_box'])) {
            update_post_meta($post_id, '_units_per_box', absint($_POST['_units_per_box']));
        }

        // Guardar textos personalizados
        if (isset($_POST['_box_unit_singular'])) {
            update_post_meta($post_id, '_box_unit_singular', sanitize_text_field($_POST['_box_unit_singular']));
        }
        if (isset($_POST['_box_unit_plural'])) {
            update_post_meta($post_id, '_box_unit_plural', sanitize_text_field($_POST['_box_unit_plural']));
        }
    }

    public function add_custom_variation_fields($loop, $variation_data, $variation) {
        echo '<div class="variable_box_quantity_fields">';

        woocommerce_wp_checkbox(array(
            'id' => 'enable_box_quantity_' . $variation->ID,
            'name' => 'enable_box_quantity[' . $loop . ']',
            'label' => __('Activar Cantidad por Caja', 'wc-quantities-per-box'),
            'value' => get_post_meta($variation->ID, 'enable_box_quantity', true),
        ));

        woocommerce_wp_text_input(array(
            'id' => 'units_per_box_' . $variation->ID,
            'name' => 'units_per_box[' . $loop . ']',
            'label' => __('Unidades por Caja', 'wc-quantities-per-box'),
            'value' => get_post_meta($variation->ID, 'units_per_box', true),
            'type' => 'number',
            'custom_attributes' => array(
                'step' => '1',
                'min' => '1'
            ),
            'description' => __('Número de unidades por caja para esta variación', 'wc-quantities-per-box')
        ));

        echo '</div>';
    }

    public function save_custom_variation_fields($variation_id, $loop) {
        $enable_box_quantity = isset($_POST['enable_box_quantity'][$loop]) ? 'yes' : 'no';
        update_post_meta($variation_id, 'enable_box_quantity', $enable_box_quantity);

        $units_per_box = isset($_POST['units_per_box'][$loop]) ? absint($_POST['units_per_box'][$loop]) : '';
        update_post_meta($variation_id, 'units_per_box', $units_per_box);
    }

    public function add_custom_variation_data($variation) {
        $variation_id = $variation['variation_id'];
        $product_id = wp_get_post_parent_id($variation_id);
        
        $variation['enable_box_quantity'] = get_post_meta($variation_id, 'enable_box_quantity', true);
        $variation['units_per_box'] = get_post_meta($variation_id, 'units_per_box', true);
        $variation['box_unit_singular'] = get_post_meta($product_id, '_box_unit_singular', true) ?: 'caja';
        $variation['box_unit_plural'] = get_post_meta($product_id, '_box_unit_plural', true) ?: 'cajas';
        
        // Añadir los textos al formulario de variaciones
        echo sprintf(
            '<script type="text/javascript">
                jQuery(function($) {
                    $("form.variations_form").data({
                        "box_unit_singular": "%s",
                        "box_unit_plural": "%s"
                    });
                });
            </script>',
            esc_attr($variation['box_unit_singular']),
            esc_attr($variation['box_unit_plural'])
        );
        
        return $variation;
    }

    public function add_simple_product_data() {
        global $product;

        if ($product && $product->is_type('simple')) {
            $enable_box_quantity = get_post_meta($product->get_id(), '_enable_box_quantity', true);
            $units_per_box = get_post_meta($product->get_id(), '_units_per_box', true);
            $box_unit_singular = get_post_meta($product->get_id(), '_box_unit_singular', true) ?: 'caja';
            $box_unit_plural = get_post_meta($product->get_id(), '_box_unit_plural', true) ?: 'cajas';

            // Siempre pasar los datos básicos (precio y textos personalizados)
            echo sprintf(
                '<script type="text/javascript">
                    jQuery(function($) {
                        $("form.cart").data({
                            "enable_box_quantity": "%s",
                            "units_per_box": "%s",
                            "product_price": "%s",
                            "box_unit_singular": "%s",
                            "box_unit_plural": "%s"
                        });
                    });
                </script>',
                esc_attr($enable_box_quantity ?: 'no'),
                esc_attr($units_per_box ?: '0'),
                esc_attr($product->get_price()),
                esc_attr($box_unit_singular),
                esc_attr($box_unit_plural)
            );
        }
    }

    public function add_cart_item_data($cart_item_data, $product_id, $variation_id) {
        $enable_box_quantity = '';
        $units_per_box = '';
        $actual_product_id = $variation_id > 0 ? wp_get_post_parent_id($variation_id) : $product_id;

        if ($variation_id > 0) {
            // Variación
            $enable_box_quantity = get_post_meta($variation_id, 'enable_box_quantity', true);
            $units_per_box = get_post_meta($variation_id, 'units_per_box', true);
        } else {
            // Producto simple
            $enable_box_quantity = get_post_meta($product_id, '_enable_box_quantity', true);
            $units_per_box = get_post_meta($product_id, '_units_per_box', true);
        }

        // Obtener textos del producto principal
        $box_unit_singular = get_post_meta($actual_product_id, '_box_unit_singular', true) ?: 'caja';
        $box_unit_plural = get_post_meta($actual_product_id, '_box_unit_plural', true) ?: 'cajas';

        if ($enable_box_quantity === 'yes' && $units_per_box) {
            $cart_item_data['enable_box_quantity'] = $enable_box_quantity;
            $cart_item_data['units_per_box'] = (int) $units_per_box;
            $cart_item_data['box_unit_singular'] = $box_unit_singular;
            $cart_item_data['box_unit_plural'] = $box_unit_plural;
        }

        return $cart_item_data;
    }

    public function display_box_quantity_in_cart($product_name, $cart_item, $cart_item_key) {
        if (isset($cart_item['enable_box_quantity']) && $cart_item['enable_box_quantity'] === 'yes' && isset($cart_item['units_per_box'])) {
            $units_per_box = (int)$cart_item['units_per_box'];
            $qty = (int)$cart_item['quantity'];
            $boxes = $qty / $units_per_box;
            
            // Usar los textos personalizados del carrito
            $unit_text = $boxes > 1 ? $cart_item['box_unit_plural'] : $cart_item['box_unit_singular'];
            
            $text = sprintf(
                '<br><span class="box-quantity-info" 
                    data-box_unit_singular="%s" 
                    data-box_unit_plural="%s">Cantidad: %d %s (%d unidades)</span>',
                esc_attr($cart_item['box_unit_singular']),
                esc_attr($cart_item['box_unit_plural']), 
                $boxes,
                $unit_text,
                $qty
            );
            
            return $product_name . $text;
        }

        return $product_name;
    }

    public function add_data_to_cart_quantity($product_quantity, $cart_item_key) {
        $cart_item = WC()->cart->get_cart_item($cart_item_key);

        if (isset($cart_item['enable_box_quantity']) && $cart_item['enable_box_quantity'] === 'yes' && isset($cart_item['units_per_box'])) {
            $units_per_box = (int)$cart_item['units_per_box'];
            // Inyectar data attributes en el input de cantidad
            $product_quantity = str_replace('<input', '<input data-enable_box_quantity="yes" data-units_per_box="' . $units_per_box . '"', $product_quantity);
        }

        return $product_quantity;
    }

    public function woocommerce_missing_notice() {
        echo '<div class="error"><p>' . sprintf(__('WooCommerce Cantidades por Caja requiere que WooCommerce esté instalado y activo. Puedes descargar %s aquí.', 'wc-quantities-per-box'), '<a href="https://woocommerce.com/" target="_blank">WooCommerce</a>') . '</p></div>';
    }

    public function enqueue_scripts() {
        // Quitar el if (is_product()) para cargar también en el carrito
        wp_enqueue_script(
            'wc-quantities-per-box',
            plugins_url('js/frontend.js', __FILE__),
            array('jquery', 'wc-add-to-cart-variation'),
            '1.0.0',
            true
        );

        wp_enqueue_style(
            'wc-quantities-per-box',
            plugins_url('css/frontend.css', __FILE__),
            array(),
            '1.0.0'
        );
    }

    public function admin_enqueue_scripts() {
        $screen = get_current_screen();
        if ($screen && $screen->id === 'product') {
            wp_enqueue_script(
                'wc-quantities-per-box-admin',
                plugins_url('js/admin.js', __FILE__),
                array('jquery'),
                '1.0.0',
                true
            );
        }
    }
}

new WC_Quantities_Per_Box();
