<?php
if (!defined('ABSPATH')) {
    exit;
}

class WCDPC_Cart_Handler {

    public function __construct() {
        
        // Hooks para la visualización y cálculo de precios en el carrito
        add_filter('woocommerce_cart_item_name', array($this, 'add_discount_badge'), 10, 3);
        add_filter('woocommerce_cart_item_price', array($this, 'modify_cart_item_price'), 10, 3);
        add_filter('woocommerce_cart_item_subtotal', array($this, 'modify_cart_item_subtotal'), 10, 3);
        add_action('woocommerce_before_calculate_totals', array($this, 'apply_cart_discounts'), 20);
    }

    /**
     * Calcula el descuento aplicable para un producto específico
     */
    private function get_product_discount($product, $quantity) {
        if (!$product) return null;

        // Obtener el ID del producto padre si es una variación
        $product_id = $product->is_type('variation') ? $product->get_parent_id() : $product->get_id();
        
        // Obtener las categorías del producto o del producto padre
        $categories = get_the_terms($product_id, 'product_cat');
        $category_ids = array();
        
        if ($categories && !is_wp_error($categories)) {
            foreach ($categories as $category) {
                $category_ids[] = $category->term_id;
            }
        }

        $unit_price = floatval($product->get_regular_price());
        $total_price = $unit_price * $quantity;
        
        $discounts = get_option('wcdpc_total_price_discounts', array());
        
        if (empty($discounts)) return null;

        // Ordenar descuentos de mayor a menor
        usort($discounts, function($a, $b) {
            return floatval($b['min_total']) - floatval($a['min_total']);
        });

        foreach ($discounts as $discount) {
            if (empty($discount['categories'])) continue;

            $min_total = floatval($discount['min_total']);
            $max_total = !empty($discount['max_total']) ? floatval($discount['max_total']) : PHP_FLOAT_MAX;

            // Verificar si el producto está en las categorías del descuento
            $intersection = array_intersect($category_ids, $discount['categories']);
            if (empty($intersection)) continue;

            if ($total_price >= $min_total && $total_price <= $max_total) {
                $percentage = floatval($discount['percentage']);
                return array(
                    'percentage' => $percentage,
                    'original_price' => $unit_price,
                    'discounted_price' => $unit_price * (1 - ($percentage / 100))
                );
            }
        }

        return null;
    }

    /**
     * Añade el badge de descuento bajo el nombre del producto
     */
    public function add_discount_badge($name, $cart_item, $cart_item_key) {
        if (is_cart()) {
            $product = $cart_item['data'];
            $quantity = $cart_item['quantity'];
            $discount = $this->get_product_discount($product, $quantity);
            
            if ($discount) {
                $name .= sprintf(
                    // '<div class="discount-percentage-badge">Porcentaje de descuento aplicado %s%%</div>',
                    $discount['percentage']
                );
            }
        }
        return $name;
    }

    /**
     * Modifica el precio unitario en el carrito (sin mostrar tachado)
     */
    public function modify_cart_item_price($price_html, $cart_item, $cart_item_key) {
        if (is_cart()) {
            $product = $cart_item['data'];
            $quantity = $cart_item['quantity'];
            $discount = $this->get_product_discount($product, $quantity);
            
            if ($discount) {
                // Código original con tachado:
                // return sprintf(
                //     '<del>%s</del> <span class="amount">%s</span>',
                //     wc_price($discount['original_price']),
                //     wc_price($discount['discounted_price'])
                // );
                
                // Nuevo código sin tachado:
                return wc_price($discount['discounted_price']);
            }
        }
        return $price_html;
    }

    /**
     * Modifica el subtotal en el carrito (sin mostrar tachado)
     */
    public function modify_cart_item_subtotal($subtotal, $cart_item, $cart_item_key) {
        if (is_cart()) {
            $product = $cart_item['data'];
            $quantity = $cart_item['quantity'];
            $discount = $this->get_product_discount($product, $quantity);
            
            if ($discount) {
                $original_total = $discount['original_price'] * $quantity;
                $discounted_total = $discount['discounted_price'] * $quantity;
                
                // Código original con tachado:
                // return sprintf(
                //     '<del>%s</del> <span class="amount">%s</span>',
                //     wc_price($original_total),
                //     wc_price($discounted_total)
                // );
                
                // Nuevo código sin tachado:
                return wc_price($discounted_total);
            }
        }
        return $subtotal;
    }

    /**
     * Aplica los descuentos a los precios antes de calcular los totales
     */
    public function apply_cart_discounts($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        if (did_action('woocommerce_before_calculate_totals') >= 2) {
            return;
        }

        foreach ($cart->get_cart() as $cart_item) {
            $product = $cart_item['data'];
            $quantity = $cart_item['quantity'];
            $discount = $this->get_product_discount($product, $quantity);
            
            if ($discount) {
                $product->set_price($discount['discounted_price']);
            } else {
                $product->set_price($product->get_regular_price());
            }
        }
    }
}
