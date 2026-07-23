<?php
/*
Plugin Name: Restricción carrito en WooCommerce
Plugin URI: https://tu-sitio-web.com
Description: Configura un pedido mínimo en WooCommerce para productos de categorías seleccionadas.
Version: 1.0.1
Author: Samator79
Author URI: https://tu-sitio-web.com
Text Domain: restriccion-bolsas
License: GPL2
*/

// Evitar acceso directo
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* ============================
   1. Página de Ajustes en Admin
   ============================ */
add_action( 'admin_menu', 'custom_minimum_order_settings_menu' );
function custom_minimum_order_settings_menu() {
	add_submenu_page(
		'woocommerce',
		'Ajustes Pedido Mínimo',
		'Pedido Mínimo',
		'manage_options',
		'custom-minimum-order-settings',
		'custom_minimum_order_settings_page'
	);
}

function custom_minimum_order_settings_page() {
	?>
	<div class="wrap">
		<h1>Ajustes de Pedido Mínimo para Categorías</h1>
		<form method="post" action="options.php">
			<?php 
				settings_fields( 'custom_minimum_order_settings_group' );
				do_settings_sections( 'custom-minimum-order-settings' );
			?>
			<table class="form-table">
				<tr valign="top">
					<th scope="row">Selecciona las Categorías</th>
					<td>
						<?php
						$terms = get_terms( array(
							'taxonomy'   => 'product_cat',
							'hide_empty' => false,
						) );
						$selected_categories = array_filter( (array) get_option( 'custom_minimum_order_categories', array() ) );
						if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
							foreach ( $terms as $term ) { ?>
								<label style="display:block; margin-bottom:5px;">
									<input type="checkbox" name="custom_minimum_order_categories[]" value="<?php echo esc_attr( $term->term_id ); ?>" <?php checked( in_array( $term->term_id, $selected_categories ) ); ?> />
									<?php echo esc_html( $term->name ); ?>
								</label>
							<?php }
						} else {
							echo 'No hay categorías disponibles.';
						}
						?>
					</td>
				</tr>
				<tr valign="top">
					<th scope="row">Monto mínimo (€)</th>
					<td>
						<input type="number" step="0.01" name="custom_minimum_order_amount" value="<?php echo esc_attr( get_option( 'custom_minimum_order_amount', 220 ) ); ?>" style="width:100px;" />
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

add_action( 'admin_init', 'custom_minimum_order_settings_init' );
function custom_minimum_order_settings_init() {
	register_setting( 'custom_minimum_order_settings_group', 'custom_minimum_order_categories', 'custom_minimum_order_sanitize_categories' );
	register_setting( 'custom_minimum_order_settings_group', 'custom_minimum_order_amount', 'floatval' );
}

function custom_minimum_order_sanitize_categories( $value ) {
	if ( is_array( $value ) ) {
		return array_map( 'absint', $value );
	}
	return array();
}

/* ===========================================
   2. Funciones de Validación y Cálculo del Total
   =========================================== */

/**
 * Verifica si un producto pertenece a las categorías restringidas
 */
function is_product_in_restricted_categories($product_id) {
    $selected_categories = array_filter((array) get_option('custom_minimum_order_categories', array()));
    
    if (empty($selected_categories)) {
        return false;
    }

    // Si es una variación, obtener el ID del producto padre
    if (get_post_type($product_id) === 'product_variation') {
        $product_id = wp_get_post_parent_id($product_id);
    }

    $product = wc_get_product($product_id);
    if (!$product) {
        return false;
    }

    // Verificar directamente si el producto está en alguna de las categorías seleccionadas
    foreach ($selected_categories as $category_id) {
        if (has_term($category_id, 'product_cat', $product_id)) {
            return true;
        }
    }
    
    return false;
}

/**
 * Calcula el total solo de los productos en categorías restringidas
 */
function get_restricted_products_total() {
    if (!function_exists('WC') || !WC()->cart) {

        return array(
            'total' => 0,
            'has_restricted' => false,
            'products' => array()
        );
    }

    $total = 0;
    $has_restricted = false;
    $restricted_products = array();

    foreach (WC()->cart->get_cart() as $cart_item) {
        $product_id = $cart_item['variation_id'] ? $cart_item['variation_id'] : $cart_item['product_id'];
        $product = wc_get_product($product_id);
        
        if (!$product) {
            continue;
        }

        if (is_product_in_restricted_categories($product_id)) {
            $line_total = $cart_item['line_subtotal'];
            $quantity = $cart_item['quantity'];
            $total += $line_total;
            $has_restricted = true;
            
            $restricted_products[] = array(
                'id' => $product_id,
                'name' => $product->get_name(),
                'price' => $product->get_price(),
                'quantity' => $quantity,
                'total' => $line_total
            );
        }
    }

    return array(
        'total' => $total,
        'has_restricted' => $has_restricted,
        'products' => $restricted_products
    );
}

/**
 * Valida el pedido mínimo solo para productos restringidos
 */
function custom_validate_minimum_order() {
    if (!function_exists('WC') || !WC()->cart) {
        return true;
    }

    $cart_info = get_restricted_products_total();
    $min_amount = floatval(get_option('custom_minimum_order_amount', 220));
    
    if (!$cart_info['has_restricted']) {
        return true;
    }
    
    if ($cart_info['total'] < $min_amount) {
        $remaining = $min_amount - $cart_info['total'];
        
        // Construir lista de productos restringidos en el carrito
        $products_list = '';
        if (!empty($cart_info['products'])) {
            $products_list = '<ul class="cart-products-list" style="margin-top: 10px;">';
            foreach ($cart_info['products'] as $product) {
                $products_list .= sprintf(
                    '<li>%s (x%d) - %s€</li>',
                    esc_html($product['name']),
                    $product['quantity'],
                    number_format($product['total'], 2)
                );
            }
            $products_list .= '</ul>';
        }
        
        $message = sprintf(
            __('Los siguientes productos requieren un pedido mínimo de %s€ (actual: %s€). </br></br>Necesitas agregar %s€ más en productos de estas categorías:%s', 'woocommerce'),
            number_format($min_amount, 2),
            number_format($cart_info['total'], 2),
            number_format($remaining, 2),
            $products_list
        );
        

        // Remover CUALQUIER aviso previo similar ANTES de añadir uno nuevo
        $notices = WC()->session->get('wc_notices', array());
        if (isset($notices['error']) && is_array($notices['error'])) {
            foreach ($notices['error'] as $key => $notice) {
                // Convertir notice a string si es un array
                $notice_text = is_array($notice) ? (isset($notice['notice']) ? $notice['notice'] : '') : $notice;
                
                // Verificar que sea string antes de usar strpos
                if (is_string($notice_text) && strpos($notice_text, 'pedido mínimo') !== false) {
                    unset($notices['error'][$key]); // Eliminar CUALQUIER aviso previo
                }
            }
            // Reindexar el array después de eliminar elementos
            $notices['error'] = array_values($notices['error']);
            WC()->session->set('wc_notices', $notices);
        }
        
        wc_add_notice($message, 'error'); // Añadir el nuevo aviso DESPUÉS de limpiar los previos
        return false;
    }
    

    return true;
}

// Verificar si estamos en el carrito o checkout
function is_cart_or_checkout() {
    return is_cart() || is_checkout();
}

// Validar solo en el carrito y checkout
function maybe_validate_cart() {
    if (!is_cart_or_checkout()) {
        return true;
    }
    return custom_validate_minimum_order();
}

// Validar en el checkout
add_action('woocommerce_checkout_process', 'custom_validate_checkout', 10);
function custom_validate_checkout() {

    if (!custom_validate_minimum_order()) {
        throw new Exception(__('No se puede proceder con el pedido debido a las restricciones de monto mínimo.', 'woocommerce'));
    }
}

// Validar en la revisión del carrito
add_action('woocommerce_check_cart_items', 'custom_check_cart_items', 10);
function custom_check_cart_items() {
    if (is_cart_or_checkout()) {

        maybe_validate_cart();
    }
}

// Bloquear acceso al checkout en servidor cuando la restricción esté activa
add_action('template_redirect', 'custom_block_checkout_if_restricted', 5);
function custom_block_checkout_if_restricted() {
    if (is_admin() || (function_exists('wp_doing_ajax') && wp_doing_ajax())) {
        return;
    }

    if (function_exists('is_checkout') && is_checkout()) {
        // Evitar afectar endpoints de gracias o pago, solo la pantalla principal de checkout
        $is_endpoint = function_exists('is_wc_endpoint_url') ? is_wc_endpoint_url() : false;
        if (!$is_endpoint) {
            // Si no cumple el mínimo, redirigir al carrito con aviso
            if (!custom_validate_minimum_order()) {
                wp_safe_redirect(wc_get_cart_url());
                exit;
            }
        }
    }
}

/* ================================================
   3. Bloquear Botones en Carrito y Checkout (JS)
   ================================================ */
// Función para obtener el estado de restricción vía AJAX
add_action('wp_ajax_check_cart_restrictions', 'ajax_check_cart_restrictions');
add_action('wp_ajax_nopriv_check_cart_restrictions', 'ajax_check_cart_restrictions');
function ajax_check_cart_restrictions() {
    check_ajax_referer('restriccion-bolsas', 'nonce');
    $cart_info = get_restricted_products_total();
    $min_amount = floatval(get_option('custom_minimum_order_amount', 220));
    
    wp_send_json(array(
        'is_restricted' => ($cart_info['has_restricted'] && $cart_info['total'] < $min_amount),
        'total' => $cart_info['total'],
        'min_amount' => $min_amount
    ));
}

// Scripts para manejar la validación del carrito
add_action('wp_footer', 'custom_cart_validation_scripts');
function custom_cart_validation_scripts() {
    if (!function_exists('WC') || !WC()->cart || !is_cart_or_checkout()) {
        return;
    }

    $cart_info = get_restricted_products_total();
    $min_amount = floatval(get_option('custom_minimum_order_amount', 220));
    
    ?>
    <script type="text/javascript">
    jQuery(document).ready(function($) {
        var isProcessing = false;
        var debounceTimer = null;

        function scheduleCheck() {
            if (isProcessing) return;
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(checkCartRestrictions, 400);
        }

        function checkCartRestrictions() {
            if (isProcessing) return;
            isProcessing = true;

            $.ajax({
                url: '<?php echo admin_url('admin-ajax.php'); ?>',
                type: 'POST',
                data: {
                    action: 'check_cart_restrictions',
                    nonce: '<?php echo wp_create_nonce('restriccion-bolsas'); ?>'
                },
                success: function(response) {
                    if (response.is_restricted) {
                        disableCheckout();
                    } else {
                        enableCheckout();
                    }
                    isProcessing = false;
                },
                error: function() {
                    isProcessing = false;
                }
            });
        }

        function disableCheckout() {
            // Deshabilitar botones de checkout
            $('.checkout-button, .checkout-button.button, #place_order').each(function() {
                $(this)
                    .addClass('disabled')
                    .prop('disabled', true)
                    .removeAttr('href')
                    .css({'pointer-events':'none', 'opacity':'0.5'});
            });
        }

        function enableCheckout() {
            // Habilitar botones de checkout
            $('.checkout-button, .checkout-button.button, #place_order').each(function() {
                $(this)
                    .removeClass('disabled')
                    .prop('disabled', false)
                    .css({'pointer-events':'auto', 'opacity':'1'});
                
                if ($(this).hasClass('checkout-button')) {
                    $(this).attr('href', '<?php echo wc_get_checkout_url(); ?>');
                }
            });
        }

        // Verificar al cargar la página
        if (<?php echo ($cart_info['has_restricted'] && $cart_info['total'] < $min_amount) ? 'true' : 'false'; ?>) {
            disableCheckout();
        }

        // Eventos que disparan la verificación (debounced)
        $(document.body).on('updated_cart_totals updated_checkout wc_fragments_loaded', scheduleCheck);
        $(document).on('change', '.qty', scheduleCheck);
        $(document).on('click', '.quantity .plus, .quantity .minus', scheduleCheck);
    });
    </script>
    <?php
}
