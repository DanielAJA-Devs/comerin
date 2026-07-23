<?php
// Exit if accessed directly
if ( !defined( 'ABSPATH' ) ) exit;

// BEGIN ENQUEUE PARENT ACTION
// AUTO GENERATED - Do not modify or remove comment markers above or below:

if ( !function_exists( 'chld_thm_cfg_locale_css' ) ):
    function chld_thm_cfg_locale_css( $uri ){
        if ( empty( $uri ) && is_rtl() && file_exists( get_template_directory() . '/rtl.css' ) )
            $uri = get_template_directory_uri() . '/rtl.css';
        return $uri;
    }
endif;
add_filter( 'locale_stylesheet_uri', 'chld_thm_cfg_locale_css' );
         
if ( !function_exists( 'child_theme_configurator_css' ) ):
    function child_theme_configurator_css() {
        wp_enqueue_style( 'chld_thm_cfg_child', trailingslashit( get_stylesheet_directory_uri() ) . 'style.css', array( 'hello-elementor','hello-elementor','hello-elementor-theme-style','hello-elementor-header-footer' ) );
    }
endif;
add_action( 'wp_enqueue_scripts', 'child_theme_configurator_css', 10 );

function agregar_custom_js_child() {
    // Registrar y agregar el script desde el tema hijo
    wp_enqueue_script(
        'custom-js-child', // Handle del script
        get_stylesheet_directory_uri() . '/custom.js', // Ruta del archivo en el child theme
        array('jquery'), // Dependencias (jQuery en este caso)
        false, // Versión (false para evitar caché en desarrollo)
        true // Carga en el footer
    );
}
add_action('wp_enqueue_scripts', 'agregar_custom_js_child');

// END ENQUEUE PARENT ACTION

/* --------------------------------------------------------------------------
 *  SHORTCODE: ¿Producto con plazo de entrega de 3 días?
 *  [producto_en_stock]  → en la ficha de producto
 *  [producto_en_stock id="123"] → en cualquier parte
 * -------------------------------------------------------------------------- */
function comerin_producto_en_stock( $atts = [] ) {

	$atts = shortcode_atts( [ 'id' => '' ], $atts, 'producto_en_stock' );
	$prod = $atts['id'] ? wc_get_product( absint( $atts['id'] ) ) : null;

	if ( ! $prod && is_product() ) {
		$prod = wc_get_product( get_the_ID() );
	}

	if ( ! $prod instanceof WC_Product ) {
		return '';
	}

	$plazo = get_post_meta( $prod->get_id(), 'plazo_de_entrega', true );
	return $plazo === '3' ? 'Sí' : 'No';
}
add_shortcode( 'producto_en_stock', 'comerin_producto_en_stock' );


/* --------------------------------------------------------------------------
 * SHORTCODE: Selector de orden de catálogo nativo de Woo
 * -------------------------------------------------------------------------- */
add_shortcode( 'wc_catalog_ordering', function () {
	ob_start();
	if ( function_exists( 'woocommerce_catalog_ordering' ) ) {
		woocommerce_catalog_ordering();
	}
	return ob_get_clean();
} );


/* --------------------------------------------------------------------------
 * AJUSTE: 12 productos por página en tienda y archivos
 * -------------------------------------------------------------------------- */
add_filter( 'loop_shop_per_page', function ( $cols ) {
	return 12;
}, 20 );


/* --------------------------------------------------------------------------
 * SHORTCODE: Contador nativo de resultados
 * -------------------------------------------------------------------------- */
add_shortcode( 'wc_result_count', function () {
	if ( ! function_exists( 'woocommerce_result_count' ) ) {
		return '';
	}
	ob_start();
	woocommerce_result_count();
	return ob_get_clean();
} );


/* --------------------------------------------------------------------------
 * SHORTCODE: Mostrar meta “plazo_de_entrega” tal cual
 * -------------------------------------------------------------------------- */
add_shortcode( 'plazo_entrega', function () {
	if ( ! is_singular( 'product' ) ) {
		return '';
	}
	return esc_html( get_post_meta( get_the_ID(), 'plazo_de_entrega', true ) );
} );


/* --------------------------------------------------------------------------
 * SHORTCODE: SKU dinámico que se actualiza al cambiar variación
 * -------------------------------------------------------------------------- */
add_shortcode( 'sku_dinamico', function ( $atts = [] ) {

    $atts = shortcode_atts( [ 'id' => '' ], $atts, 'sku_dinamico' );
    $prod = $atts['id'] ? wc_get_product( absint( $atts['id'] ) ) : null;

    // Si no se pasa id, intenta obtener el producto actual en la ficha
    if ( ! $prod && is_product() ) {
        $prod = wc_get_product( get_the_ID() );
    }

    if ( ! $prod instanceof WC_Product || ! $prod->get_id() ) {
        return '';
    }

    ob_start(); ?>
    <span id="sku-dinamico" class="sku" itemprop="sku"><?php echo esc_html( $prod->get_sku() ); ?></span>

    <?php
    if ( ! wp_script_is( 'sku-dinamico-js', 'enqueued' ) ) :
        wp_register_script( 'sku-dinamico-js', '', [], null, true );
        wp_enqueue_script( 'sku-dinamico-js' );
        wp_add_inline_script( 'sku-dinamico-js', "
        document.addEventListener('DOMContentLoaded', () => {
            const skuSpan = document.getElementById('sku-dinamico');
            if (!skuSpan) return;

            const form = document.querySelector('form.variations_form');
            if (!form) return;

            form.addEventListener('change', () => {
                const varId = form.querySelector('input[name=\"variation_id\"]').value;
                const prodId = {$prod->get_id()};

                const endpoint = varId ? `/wp-json/wc/store/products/${varId}` : `/wp-json/wc/store/products/${prodId}`;

                fetch(endpoint)
                    .then(r => r.ok ? r.json() : null)
                    .then(data => {
                        if (data && data.sku !== undefined) {
                            skuSpan.textContent = data.sku || '';
                        }
                    });
            });
        });", 'after' );
    endif;

    return ob_get_clean();
} );

/**
 * Override del breakpoint móvil del plugin Filter Everything Pro
 * Cambia de 768px a 1024px
 */
add_filter('wpc_mobile_width', function($width) {
    return 1024;
});


// Desactiva Heartbeat en el frontal y reduce frecuencia en admin
add_action('init', function () {
  if (!is_admin()) { wp_deregister_script('heartbeat'); } // frontal sin pings
}, 100);

add_filter('heartbeat_settings', function ($s) {
  $s['interval'] = 120; // 2 min en admin (menos carga)
  return $s;
}, 99);


//SNNIPPETS PARA CORREGIR BUG DE ORDEN RECIBIDA DE WOOCOMMERCE CON ELEMENTOR
/* ===== Utilidad: obtener el pedido desde la URL/endpoint ===== */
function mi_obtener_pedido_desde_request() {
    $order_id = isset($_GET['order']) ? absint($_GET['order']) : 0;
    $key      = isset($_GET['key']) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';

    // Si no hay order_id pero sí key, intenta resolver el ID por la key
    if ( ! $order_id && $key && function_exists('wc_get_order_id_by_order_key') ) {
        $order_id = wc_get_order_id_by_order_key( $key );
    }

    // Si seguimos sin order_id, intenta leer el endpoint /order-received/{ID}/
    if ( ! $order_id && function_exists('get_query_var') ) {
        $maybe = get_query_var( 'order-received' );
        if ( $maybe ) $order_id = absint( $maybe );
    }

    if ( ! $order_id ) return false;

    $order = wc_get_order( $order_id );
    if ( ! $order ) return false;

    // Si viene key, valida que coincida
    if ( $key && $order->get_order_key() !== $key ) return false;

    return $order;
}

/* ===== Shortcode [mi_resumen_pedido]: render propio (sin plantillas WC) ===== */
add_shortcode('mi_resumen_pedido', function () {
    $order = mi_obtener_pedido_desde_request();
    if ( ! $order ) {
        return '<p>No se encontró el pedido.</p>';
    }

    $html = '';

    // Estilos mínimos para que sea legible incluso con Canvas/plantillas
    $html .= '<style>
        .mi-thankyou{max-width:900px;margin:24px auto;padding:0 12px}
        .mi-thankyou h2{margin:18px 0}
        .mi-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
        .mi-card{border:1px solid #e5e7eb;border-radius:8px;padding:16px}
        .mi-table{width:100%;border-collapse:collapse}
        .mi-table th,.mi-table td{padding:8px;border-bottom:1px solid #eee;text-align:left;vertical-align:top}
        .mi-totals td{padding:6px 8px}
        @media(max-width:720px){.mi-grid{grid-template-columns:1fr}}
    </style>';

    // Estado fallido: mostrar reintento de pago
    if ( $order->has_status('failed') ) {
        $pay_url = esc_url( $order->get_checkout_payment_url() );
        $html .= '<div class="mi-thankyou mi-card">
            <h2>El pago ha fallado</h2>
            <p>Tu pedido no pudo procesarse.</p>
            <p><a class="button" href="'.$pay_url.'">Intentar pagar nuevamente</a></p>
        </div>';
        return $html;
    }

    // Cabecera
    $order_number = esc_html( $order->get_order_number() );
    $date_created = $order->get_date_created() ? esc_html( $order->get_date_created()->date_i18n( get_option('date_format').' '.get_option('time_format') ) ) : '';
    $billing_email = esc_html( $order->get_billing_email() );
    $payment_method = esc_html( $order->get_payment_method_title() );
    $order_total = wp_kses_post( $order->get_formatted_order_total() );

    $html .= '<div class="mi-thankyou">
        <h2>¡Gracias! Tu pedido se ha recibido.</h2>
        <div class="mi-grid">
            <div class="mi-card">
                <h3>Resumen</h3>
                <table class="mi-table">
                    <tr><th>Número de pedido</th><td>#'.$order_number.'</td></tr>
                    <tr><th>Fecha</th><td>'.$date_created.'</td></tr>
                    <tr><th>Email</th><td>'.$billing_email.'</td></tr>
                    <tr><th>Método de pago</th><td>'.$payment_method.'</td></tr>
                    <tr><th>Total</th><td>'.$order_total.'</td></tr>
                </table>
            </div>';

    // Direcciones
    $billing_address  = $order->get_formatted_billing_address();
    $shipping_address = $order->get_formatted_shipping_address();

    $html .= '<div class="mi-card">
        <h3>Direcciones</h3>
        <div class="mi-grid" style="grid-template-columns:1fr 1fr;gap:12px">
            <div><strong>Facturación</strong><br>'.wp_kses_post( $billing_address ?: '—' ).'</div>
            <div><strong>Envío</strong><br>'.wp_kses_post( $shipping_address ?: '—' ).'</div>
        </div>
    </div>
    </div>'; // fin grid superior

    // Items
    $html .= '<div class="mi-card" style="margin-top:16px">
        <h3>Artículos</h3>
        <table class="mi-table"><thead><tr><th>Producto</th><th>Cantidad</th><th>Importe</th></tr></thead><tbody>';

    foreach ( $order->get_items() as $item_id => $item ) {
        $name  = esc_html( $item->get_name() );
        $qty   = esc_html( $item->get_quantity() );
        $total = wp_kses_post( $order->get_formatted_line_subtotal( $item ) );

        // Metadatos de la variación/atributos
        $meta_html = '';
        $meta = $item->get_formatted_meta_data( '' );
        if ( ! empty( $meta ) ) {
            $meta_html .= '<div style="color:#555;font-size:12px">';
            foreach ( $meta as $meta_item ) {
                $meta_html .= '<div>'.wp_kses_post( $meta_item->display_key ).': '.wp_kses_post( $meta_item->display_value ).'</div>';
            }
            $meta_html .= '</div>';
        }

        $html .= '<tr>
            <td>'.$name.$meta_html.'</td>
            <td>'.$qty.'</td>
            <td>'.$total.'</td>
        </tr>';
    }
    $html .= '</tbody></table>';

    // Totales
    $totals = $order->get_order_item_totals();
    if ( ! empty( $totals ) ) {
        $html .= '<table class="mi-table mi-totals" style="margin-top:10px">';
        foreach ( $totals as $total ) {
            $label = wp_kses_post( $total['label'] );
            $value = wp_kses_post( $total['value'] );
            $html .= '<tr><td style="width:50%">'.$label.'</td><td>'.$value.'</td></tr>';
        }
        $html .= '</table>';
    }

    // Descargas (si aplica)
    if ( $order->has_downloadable_item() && $order->is_download_permitted() ) {
        $downloads = $order->get_downloadable_items();
        if ( ! empty( $downloads ) ) {
            $html .= '<div style="margin-top:16px">
                <h3>Descargas</h3><ul>';
            foreach ( $downloads as $file ) {
                $html .= '<li><a href="'.esc_url( $file['download_url'] ).'">'.esc_html( $file['download_name'] ).'</a></li>';
            }
            $html .= '</ul></div>';
        }
    }

    // Nota del cliente
    if ( $order->get_customer_note() ) {
        $html .= '<div class="mi-card" style="margin-top:16px"><strong>Nota:</strong> '.esc_html( $order->get_customer_note() ).'</div>';
    }

    $html .= '</div>'; // fin mi-card items global

    return $html;
});

/* ===== Redirige tras completar compra a tu página personalizada con ?order&key =====
   Cambia el slug si tu página no es "resumen-de-la-compra" */
add_filter('woocommerce_get_checkout_order_received_url', function( $url, $order ) {
    if ( ! $order || is_wp_error( $order ) ) return $url;

    $page = get_page_by_path( 'resumen-de-la-compra' ); // AJUSTA si usas otro slug
    if ( ! $page ) return $url;

    // Si el pedido falló, no toques la URL (para que Woo muestre el error en checkout)
    if ( $order->has_status('failed') ) return $url;

    $custom = add_query_arg(
        array(
            'order' => $order->get_id(),
            'key'   => $order->get_order_key(),
        ),
        get_permalink( $page->ID )
    );

    return $custom;
}, 999, 2);

/* ===== Si alguien cae en /order-received/{ID}/?key=..., redirige a tu página ===== */
add_action('template_redirect', function() {
    if ( function_exists('is_wc_endpoint_url') && is_wc_endpoint_url('order-received') ) {
        $order_id = absint( get_query_var('order-received') );
        $key      = isset($_GET['key']) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
        $page     = get_page_by_path( 'resumen-de-la-compra' ); // AJUSTA slug si procede
        if ( $order_id && $key && $page ) {
            $url = add_query_arg(
                array( 'order' => $order_id, 'key' => $key ),
                get_permalink( $page->ID )
            );
            wp_safe_redirect( $url );
            exit;
        }
    }
});

//REDIRTIGIR TIENDA A HOME
add_action( 'template_redirect', function() {
    if ( is_shop() ) {
        wp_redirect( home_url() ); // Cambia home_url() por la URL que quieras
        exit;
    }
});