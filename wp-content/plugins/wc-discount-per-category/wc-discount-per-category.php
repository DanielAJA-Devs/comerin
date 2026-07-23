<?php
/**
 * Plugin Name: WC Discount Per Category
 * Description: Plugin para aplicar descuentos por cantidad y precio total en WooCommerce
 * Version: 1.0.1
 * Author: Samator79
 * Text Domain: wc-discount-per-category
 * Requires at least: 5.0
 * Requires PHP: 7.2
 */

if (!defined('ABSPATH')) {
    exit;
}

// Definir constantes
define('WCDPC_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('WCDPC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('WCDPC_VERSION', '1.0.1');

// Verificar que WooCommerce está instalado y activado
function wcdpc_check_woocommerce() {
    if (!class_exists('WooCommerce')) {
        add_action('admin_notices', function() {
            echo '<div class="error"><p>';
            echo __('WC Discount Per Category requiere que WooCommerce esté instalado y activado.', 'wc-discount-per-category');
            echo '</p></div>';
        });
        return false;
    }
    return true;
}

// Cargar las clases del plugin
function wcdpc_load_classes() {
    require_once WCDPC_PLUGIN_PATH . 'includes/class-discount-handler.php';
    require_once WCDPC_PLUGIN_PATH . 'includes/admin-settings.php';
    require_once WCDPC_PLUGIN_PATH . 'includes/cart-handler.php';
}

// Inicializar el plugin
function wcdpc_init() {
    // Verificar WooCommerce antes de continuar
    if (!wcdpc_check_woocommerce()) {
        return;
    }

    // Cargar clases
    wcdpc_load_classes();

    // Inicializar componentes
    try {
        new WCDPC_Discount_Handler();
        new WCDPC_Admin_Settings();
        new WCDPC_Cart_Handler();
    } catch (Exception $e) {

    }
}

// Asegurarnos de que WooCommerce esté completamente cargado antes de inicializar
add_action('woocommerce_init', 'wcdpc_init');

// Registrar scripts y estilos
function wcdpc_enqueue_scripts() {
    if (!is_admin() && is_product()) {
        global $product;
        
        // Asegurarnos de que $product sea un objeto WC_Product
        if (!is_object($product)) {
            $product = wc_get_product(get_the_ID());
        }
        
        wp_enqueue_script(
            'wcdpc-script', 
            WCDPC_PLUGIN_URL . 'assets/script.js',
            array('jquery'),
            WCDPC_VERSION,
            true
        );

        // Obtener los descuentos configurados
        $discounts = get_option('wcdpc_total_price_discounts', array());
        
        // Obtener las categorías del producto actual
        $product_categories = array();
        if ($product && is_a($product, 'WC_Product')) {
            $product_categories = $product->get_category_ids();
        }
        
        wp_localize_script('wcdpc-script', 'wcdpc_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('wcdpc-nonce'),
            'currency_symbol' => get_woocommerce_currency_symbol(),
            'discounts' => $discounts,
            'product_categories' => $product_categories
        ));
    }

    // Cargar estilos CSS para el carrito y página de producto
    if (is_cart() || is_checkout() || is_product()) {
        wp_enqueue_style(
            'wcdpc-cart-style',
            WCDPC_PLUGIN_URL . 'assets/cart-style.css',
            array(),
            WCDPC_VERSION
        );
    }
}
add_action('wp_enqueue_scripts', 'wcdpc_enqueue_scripts');

// Registrar scripts y estilos del admin
function wcdpc_admin_enqueue_scripts($hook) {
    // Solo cargar en la página de configuración del plugin
    if ($hook !== 'toplevel_page_wcdpc-settings') {
        return;
    }
    
    // Cargar estilos CSS
    wp_enqueue_style('wcdpc-admin-style',
        WCDPC_PLUGIN_URL . 'assets/admin-style.css',
        array(),
        WCDPC_VERSION
    );
    
    // Cargar jQuery y el script de selección de categorías
    wp_enqueue_script('jquery');
    wp_enqueue_script('wcdpc-category-selection',
        WCDPC_PLUGIN_URL . 'assets/admin-category-selection.js',
        array('jquery'),
        WCDPC_VERSION,
        true
    );
}
add_action('admin_enqueue_scripts', 'wcdpc_admin_enqueue_scripts');

// Función de activación
register_activation_hook(__FILE__, 'wcdpc_activate');
function wcdpc_activate() {
    // Verificar WooCommerce antes de activar
    if (!wcdpc_check_woocommerce()) {
        deactivate_plugins(plugin_basename(__FILE__));
        wp_die(__('WC Discount Per Category requiere que WooCommerce esté instalado y activado.', 'wc-discount-per-category'));
    }

    // Crear opciones por defecto si no existen
    if (!get_option('wcdpc_total_price_discounts')) {
        update_option('wcdpc_total_price_discounts', array());
    }
}

// Función de desactivación
register_deactivation_hook(__FILE__, 'wcdpc_deactivate');
function wcdpc_deactivate() {
    // Limpiar cualquier caché o datos temporales si es necesario
}

// Añadir después de la función wcdpc_enqueue_scripts existente
// function wcdpc_enqueue_cart_scripts() {
//     if (is_cart() || is_checkout() || wp_doing_ajax()) {
//         wp_enqueue_script(
//             'wcdpc-cart-script',
//             WCDPC_PLUGIN_URL . 'assets/cart-script.js',
//             array('jquery'),
//             time(),
//             true
//         );
//
//         wp_enqueue_style(
//             'wcdpc-cart-style',
//             WCDPC_PLUGIN_URL . 'assets/cart-style.css'
//         );
//
//         wp_localize_script('wcdpc-cart-script', 'wcdpc_cart', array(
//             'ajax_url' => admin_url('admin-ajax.php'),
//             'nonce' => wp_create_nonce('wcdpc-cart-nonce'),
//             'currency_symbol' => get_woocommerce_currency_symbol()
//         ));
//     }
// }
// add_action('wp_enqueue_scripts', 'wcdpc_enqueue_cart_scripts'); 