jQuery(document).ready(function($) {


    // Variables globales
    let originalUnitPrice = 0;
    const CURRENCY_SYMBOL = '<span class="woocommerce-Price-currencySymbol">' +
        $('.woocommerce-Price-currencySymbol').first().text() +
        '</span>';

    // Función para verificar si el producto está en alguna categoría de descuento
    function isProductInCategoryDiscount() {
        if (!wcdpc_ajax.product_categories || !wcdpc_ajax.discounts) {
            return false; // No hay categorías de producto o descuentos, no aplicar
        }

        for (const discount of wcdpc_ajax.discounts) {
            if (discount.categories) {
                const productCategories = wcdpc_ajax.product_categories.map(Number);
                const discountCategories = discount.categories.map(Number);
                if (productCategories.some(cat => discountCategories.includes(cat))) {
                    return true; // El producto está en al menos una categoría de descuento
                }
            }
        }
        return false; // El producto no está en ninguna categoría de descuento
    }

    // Verificar si el producto está en categorías de descuento antes de proceder
    if (!isProductInCategoryDiscount()) {

        return; // Salir del script si el producto no está en las categorías de descuento
    }

    // Función para obtener el precio unitario actual
    function getCurrentUnitPrice() {
        // Si es un producto variable, obtener el precio de la variación seleccionada
        if ($('form.variations_form').length) {
            const variation = $('form.variations_form').data('current_variation');
            if (variation && variation.display_price) {
                return parseFloat(variation.display_price);
            }
        }
        
        // Para productos simples o cuando no hay variación seleccionada
        return parseFloat($('.box-pricing .unit-price .amount').text().replace(',', '.')) || 0;
    }

    // Función para actualizar el precio original
    function updateOriginalPrice() {
        originalUnitPrice = getCurrentUnitPrice();

    }

    // Función para calcular el descuento
    function calculateDiscount(totalPrice) {
        var discounts = wcdpc_ajax.discounts;
        if (!discounts || !discounts.length) return null;

        // Ordenar descuentos de mayor a menor
        discounts.sort((a, b) => parseFloat(b.min_total) - parseFloat(a.min_total));

        for (var discount of discounts) {
            var minTotal = parseFloat(discount.min_total);
            var maxTotal = discount.max_total ? parseFloat(discount.max_total) : Infinity;
            
            // Verificar si el producto pertenece a las categorías del descuento
            if (wcdpc_ajax.product_categories && discount.categories) {
                const productCategories = wcdpc_ajax.product_categories.map(Number);
                const discountCategories = discount.categories.map(Number);
                
                if (!productCategories.some(cat => discountCategories.includes(cat))) {
                    continue; // Saltar este descuento si el producto no está en las categorías
                }
            }

            if (totalPrice >= minTotal && totalPrice <= maxTotal) {
                return {
                    percentage: parseFloat(discount.percentage),
                    minTotal: minTotal,
                    maxTotal: maxTotal
                };
            }
        }
        return null;
    }

    // Función para actualizar la visualización del precio
    function updatePriceDisplay() {
        var $boxPricing = $('.box-pricing');
        if (!$boxPricing.length) return;

        // Obtener cantidad
        var quantity = parseInt($('input.qty').val()) || 1;
        
        // Calcular precio total usando el precio unitario original
        var totalPrice = originalUnitPrice * quantity;



        var discount = calculateDiscount(totalPrice);


        if (discount) {
            // Calcular precio total con descuento
            var discountedTotal = totalPrice * (1 - (discount.percentage / 100));
            
            // Calcular precio unitario con descuento (será el que se muestra como principal)
            var discountedUnitPrice = originalUnitPrice * (1 - (discount.percentage / 100));

            // Mostrar solo el precio unitario con descuento como principal
            $('.box-pricing .unit-price').html(
                'Precio unidad: ' +
                '<span class="price-wrapper">' +
                    '<span class="amount">' + formatPrice(discountedUnitPrice) + '</span>' + CURRENCY_SYMBOL +
                '</span>'
            );

            // Mostrar solo el precio total con descuento como principal
            $('.box-pricing .total-price').html(
                'Precio total: ' +
                '<span class="price-wrapper">' +
                    '<span class="amount">' + formatPrice(discountedTotal) + '</span>' + CURRENCY_SYMBOL +
                '</span>'
            );

            // Información de rangos desactivada para evitar errores de rangeText
            if ($('.discount-range-info').length) {
                $('.discount-range-info').hide();
            }
        } else {
            // Sin descuento - mostrar precio unitario original
            $('.box-pricing .unit-price').html(
                'Precio unidad: ' +
                '<span class="price-wrapper">' +
                '<span class="amount">' + formatPrice(originalUnitPrice) + '</span>' + CURRENCY_SYMBOL +
                '</span>'
            );

            $('.box-pricing .total-price').html(
                'Precio total: ' +
                '<span class="price-wrapper">' +
                '<span class="amount">' + formatPrice(totalPrice) + '</span>' + CURRENCY_SYMBOL +
                '</span>'
            );
            $('.discount-range-info').hide();
        }
    }

    // Función auxiliar para formatear precios
    function formatPrice(price) {
        return price.toFixed(2).replace('.', ',');
    }

    // Observar cambios en la cantidad
    $(document).on('change', 'input.qty', function() {

        updatePriceDisplay();
    });

    // Observar cambios en variaciones
    $(document).on('found_variation', 'form.variations_form', function(event, variation) {

        updateOriginalPrice(); // Actualizar precio original cuando cambia la variación
        setTimeout(updatePriceDisplay, 100);
    });

    // Observar clicks en los botones más/menos
    $(document).on('click', '.quantity .plus, .quantity .minus', function() {

        setTimeout(updatePriceDisplay, 100);
    });

    // Inicialización
    $(document).on('wc_variation_form', function() {

        updateOriginalPrice();
        updatePriceDisplay();
    });

    // Actualización inicial para productos simples
    if (!$('form.variations_form').length) {
        setTimeout(function() {
            updateOriginalPrice();
            updatePriceDisplay();
        }, 500);
    }
});