<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCDPC_Discount_Handler {
    private $selected_categories;
    
    public function __construct() {
        // Eliminamos estos filtros que modificaban el precio unitario
        // add_filter('woocommerce_product_get_price', array($this, 'apply_discounts'), 10, 2);
        // add_filter('woocommerce_product_get_regular_price', array($this, 'apply_discounts'), 10, 2);
        // add_filter('woocommerce_product_variation_get_price', array($this, 'apply_discounts'), 10, 2);
        // add_filter('woocommerce_product_variation_get_regular_price', array($this, 'apply_discounts'), 10, 2);
        
        // Solo mantenemos estos hooks
        add_action('woocommerce_before_add_to_cart_button', array($this, 'show_discount_message'));
        add_action('wp_ajax_wcdpc_get_discount', array($this, 'ajax_get_discount'));
        add_action('wp_ajax_nopriv_wcdpc_get_discount', array($this, 'ajax_get_discount'));
        
        // Añadir hook para inicializar datos de descuento
        add_action('woocommerce_before_single_product', array($this, 'add_discount_data'));
        
        $this->selected_categories = get_option('wcdpc_categories', array());
    }
    
    /**
     * Verifica si un producto pertenece a las categorías seleccionadas
     */
    private function is_product_in_selected_categories($product) {
        if (empty($this->selected_categories)) {
            return true;
        }
        
        $product_categories = $product->get_category_ids();
        return array_intersect($product_categories, $this->selected_categories) ? true : false;
    }
    
    /**
     * Verifica si un producto pertenece a las categorías del descuento
     */
    private function is_product_in_discount_categories($product, $discount) {
        if (empty($discount['categories'])) {
            return true; // Si no hay categorías seleccionadas, aplicar a todas
        }
        
        $product_categories = $product->get_category_ids();
        return array_intersect($product_categories, $discount['categories']) ? true : false;
    }
    
    /**
     * Aplica los descuentos configurados al precio del producto
     */
    public function apply_discounts($price, $product) {
        if (!is_admin() && $product && is_object($product)) {
            try {
                $quantity = $this->get_cart_quantity($product);
                $discount_percentage = $this->calculate_discount_percentage($price, $quantity, $product);
                
                if ($discount_percentage > 0) {
                    $price = $price * (1 - ($discount_percentage / 100));
                }
            } catch (Exception $e) {

            }
        }
        
        return $price;
    }
    
    /**
     * Obtiene la cantidad del producto en el carrito
     */
    private function get_cart_quantity($product) {
        $quantity = 1;
        
        if (function_exists('WC') && WC()->cart && !is_null(WC()->cart)) {
            foreach (WC()->cart->get_cart() as $cart_item) {
                if ($cart_item['product_id'] == $product->get_id() || 
                    (isset($cart_item['variation_id']) && $cart_item['variation_id'] == $product->get_id())) {
                    $quantity = $cart_item['quantity'];
                    break;
                }
            }
        }
        
        return $quantity;
    }
    
    /**
     * Calcula el porcentaje de descuento basado en la cantidad y precio total
     */
    private function calculate_discount_percentage($price, $quantity, $product) {
        if (!$product || !is_object($product)) {
            return 0;
        }

        $discount_percentage = 0;
        
        // Calcular el precio total actual
        $total_price = floatval($price) * $quantity;
        
        // Obtener los descuentos por precio total ordenados por min_total de mayor a menor
        $total_price_discounts = get_option('wcdpc_total_price_discounts', array());
        usort($total_price_discounts, function($a, $b) {
            return $b['min_total'] - $a['min_total'];
        });

        // Aplicar el descuento correspondiente al rango de precio
        foreach ($total_price_discounts as $discount) {
            if ($total_price >= floatval($discount['min_total']) && 
                $this->is_product_in_discount_categories($product, $discount)) {
                $discount_percentage = floatval($discount['percentage']);
                break; // Tomar solo el primer descuento aplicable (el más alto)
            }
        }
        
        return $discount_percentage;
    }

    /**
     * Muestra el mensaje de descuento en la página del producto
     */
    public function show_discount_message() {
        global $product;
        
        if (!is_object($product) || !method_exists($product, 'get_price')) {
            return;
        }
        
        $price = $product->get_price();
        $regular_price = $product->get_regular_price();
        
        if ($price && $regular_price && $price < $regular_price) {
            $discount_percentage = round((($regular_price - $price) / $regular_price) * 100);
            echo '<div class="discount-info">';
            echo sprintf(
                __('¡Ahorra un %d%%! Precio original: %s', 'wc-discount-per-category'),
                $discount_percentage,
                wc_price($regular_price)
            );
            echo '</div>';
        }
    }

    /**
     * Obtiene el descuento aplicable para un producto y cantidad específicos
     */
    public function get_applicable_discount($product, $quantity) {


        
        if (!$product || !is_object($product)) {

            return array('percentage' => 0);
        }

        $price = $product->get_price();
        $total_price = floatval($price) * $quantity;

        
        // Obtener los descuentos
        $total_price_discounts = get_option('wcdpc_total_price_discounts', array());

        
        // Encontrar el descuento aplicable según el rango
        foreach ($total_price_discounts as $discount) {
            $min_total = floatval($discount['min_total']);
            $max_total = !empty($discount['max_total']) ? floatval($discount['max_total']) : PHP_FLOAT_MAX;
            
            if ($total_price >= $min_total && 
                $total_price <= $max_total && 
                $this->is_product_in_discount_categories($product, $discount)) {
                return array(
                    'percentage' => floatval($discount['percentage']),
                    'min_total' => $min_total,
                    'max_total' => $max_total
                );
            }
        }
        
        return array(
            'percentage' => 0,
            'min_total' => 0,
            'max_total' => 0
        );
    }

    /**
     * Añadir datos de descuento al JavaScript
     */
    public function add_discount_data() {
        global $product;
        
        if (!$product) return;
        
        // Obtener el descuento inicial (para la cantidad mínima)
        $initial_quantity = $product->get_min_purchase_quantity();
        $discount_data = $this->get_applicable_discount($product, $initial_quantity);
        
        wp_localize_script('wcdpc-cart-script', 'wcdpc_discount_data', array(
            'initial_discount' => $discount_data
        ));
    }

    public function ajax_get_discount() {


        
        check_ajax_referer('wcdpc-nonce', 'nonce');
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $variation_id = isset($_POST['variation_id']) ? intval($_POST['variation_id']) : 0;
        $quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
        

        
        $product = $variation_id ? wc_get_product($variation_id) : wc_get_product($product_id);
        
        if (!$product) {

            wp_send_json_error();
            return;
        }
        
        $discount_data = $this->get_applicable_discount($product, $quantity);

        
        wp_send_json_success($discount_data);
    }
} 