jQuery(document).ready(function($) {
    const CURRENCY_SYMBOL = wcdpc_cart.currency_symbol;

    function updateCartItemPrices() {
        $('.woocommerce-cart-form__cart-item').each(function() {
            const $cartItem = $(this);
            const quantity = parseInt($cartItem.find('input.qty').val()) || 1;
            const productId = parseInt($cartItem.find('.product-remove a').data('product_id'));
            const variationId = parseInt($cartItem.find('.product-remove a').data('variation_id')) || 0;
            
            // Obtener el precio original del data attribute o guardarlo si no existe
            let originalPrice = $cartItem.data('original-price');
            if (!originalPrice) {
                originalPrice = parseFloat($cartItem.find('.product-price .amount').first().text().replace(/[^0-9,.]/g, '').replace(',', '.'));
                $cartItem.data('original-price', originalPrice);
            }



            // Obtener descuento vía AJAX
            $.ajax({
                url: wcdpc_cart.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcdpc_get_cart_discount',
                    nonce: wcdpc_cart.nonce,
                    product_id: productId,
                    variation_id: variationId,
                    quantity: quantity,
                    originalPrice: originalPrice
                },
                success: function(response) {
                    if (response.success && response.data) {
                        updateCartItemDisplay($cartItem, response.data, originalPrice);
                        // Actualizar el carrito completo
                        updateCartTotals();
                    }
                }
            });
        });
    }

    function updateCartItemDisplay($cartItem, discount, originalPrice) {
        const quantity = parseInt($cartItem.find('input.qty').val()) || 1;
        
        if (discount && discount.percentage > 0) {
            const discountedUnitPrice = originalPrice * (1 - (discount.percentage / 100));
            const originalTotal = originalPrice * quantity;
            const discountedTotal = discountedUnitPrice * quantity;

            // Actualizar precio unitario (manteniendo el original)
            $cartItem.find('.product-price').html(
                `<span class="original-price">${formatPrice(originalPrice)}${CURRENCY_SYMBOL}</span> ` +
                `<span class="discounted-price">${formatPrice(discountedUnitPrice)}${CURRENCY_SYMBOL}</span>`
            );

            // Actualizar subtotal
            $cartItem.find('.product-subtotal').html(
                `<del>${formatPrice(originalTotal)}${CURRENCY_SYMBOL}</del> ` +
                `<span class="amount">${formatPrice(discountedTotal)}${CURRENCY_SYMBOL}</span>`
            );

            // Actualizar o añadir badge de descuento
            const $badge = $cartItem.find('.discount-percentage-badge');
            if ($badge.length) {
                $badge.text(`Porcentaje de descuento aplicado ${discount.percentage}%`);
            } else {
                $cartItem.find('.product-name').append(
                    `<div class="discount-percentage-badge">Porcentaje de descuento aplicado ${discount.percentage}%</div>`
                );
            }

            // Guardar el precio con descuento para los totales
            $cartItem.data('discounted-price', discountedUnitPrice);
        } else {
            // Sin descuento - mostrar solo precio original
            $cartItem.find('.product-price').html(
                `<span class="amount">${formatPrice(originalPrice)}${CURRENCY_SYMBOL}</span>`
            );
            $cartItem.find('.product-subtotal').html(
                `<span class="amount">${formatPrice(originalPrice * quantity)}${CURRENCY_SYMBOL}</span>`
            );
            $cartItem.find('.discount-percentage-badge').remove();
            $cartItem.removeData('discounted-price');
        }
    }

    function updateCartTotals() {
        // Trigger actualización del carrito de WooCommerce
        $('[name="update_cart"]').prop('disabled', false).trigger('click');
    }

    function formatPrice(price) {
        return parseFloat(price).toFixed(2).replace('.', ',');
    }

    // Event listeners
    $(document).on('change', '.qty', function() {
        updateCartItemPrices();
    });

    $(document).on('click', '.quantity .plus, .quantity .minus', function() {
        setTimeout(updateCartItemPrices, 100);
    });

    // Inicialización
    updateCartItemPrices();
}); 