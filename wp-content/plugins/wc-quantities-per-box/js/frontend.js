jQuery(function($) {
    var QuantitiesPerBoxProduct = {
        init: function() {
            this.variationForm = $('.variations_form');
            this.quantityInput = $('form.cart input.qty');
            this.isVariable = this.variationForm.length > 0;
            this.priceElement = $('.price .amount:first');
            
            // Solo proceder si hay un formulario de carrito válido
            var $cartForm = $('form.cart');
            if (!$cartForm.length) return;
            
            // Siempre modificar el frontend (crear elementos visuales)
            this.createPriceElements();
            this.addQuantityButtons();
            this.bindProductEvents();
            
            // Aplicar lógica específica según el tipo de producto
            if (!this.isVariable) {
                this.initializeSimpleProduct();
            }
        },

        initializeSimpleProduct: function() {
            var $form = $('form.cart');
            var pluginEnabled = $form.data('enable_box_quantity') === 'yes';
            
            // Siempre obtener y asignar el precio del producto simple
            var productPrice = $form.data('product_price');
            if (productPrice && !isNaN(parseFloat(productPrice))) {
                this.currentPrice = parseFloat(productPrice);
            }
            
            if (pluginEnabled) {
                // Plugin activado: aplicar lógica de cantidades por caja
                this.currentUnitsPerBox = parseInt($form.data('units_per_box')) || 0;
                
                // Establecer la cantidad inicial al mínimo requerido
                if (this.currentUnitsPerBox > 0) {
                    this.quantityInput.val(this.currentUnitsPerBox);
                }
                
                this.updateQuantityStep(true);
                this.updatePriceDisplay();
                this.updateBoxQuantityText();
            } else {
                // Plugin desactivado: usar cantidades normales de 1 en 1
                this.currentUnitsPerBox = 0;
                this.updateQuantityStep(false);
                
                // Mostrar solo la etiqueta "Cantidad:" sin información de cajas/unidades
                $('.box-quantity-text').html('<span class="quantity-label">Cantidad:</span>').show();
                
                // Mostrar precios unitario y total
                this.updatePriceDisplay();
                
                // Asegurar que la cantidad inicial sea 1
                if (!this.quantityInput.val() || this.quantityInput.val() < 1) {
                    this.quantityInput.val(1);
                }
            }
        },

        createPriceElements: function() {
            // Crear e insertar elementos de precio antes del input de cantidad
            if (!this.quantityInput.length) return;
            var priceHtml = '<div class="box-pricing">' +
                '<div class="unit-price">Precio unidad: <span class="price-wrapper"><span class="amount"></span><span class="currency">€</span></span></div>' +
                '<div class="total-price">Precio total: <span class="price-wrapper"><span class="amount"></span><span class="currency">€</span></span></div>' +
                '<div class="tax-disclaimer">*precios sin IVA</div>' +
                '</div>';
            
            var boxQuantityHtml = '<div class="box-quantity-text"></div>';
            
            this.quantityInput.closest('.quantity').before(priceHtml + boxQuantityHtml);
        },

        addQuantityButtons: function() {
            // Añadir botones más y menos si no existen
            var $quantity = this.quantityInput.closest('.quantity');
            if (!$quantity.find('.minus').length) {
                this.quantityInput.before('<button type="button" class="minus">−</button>');
            }
            if (!$quantity.find('.plus').length) {
                this.quantityInput.after('<button type="button" class="plus">+</button>');
            }
        },

        bindProductEvents: function() {
            if (this.isVariable) {
                this.variationForm
                    .on('found_variation', this.onVariationFound.bind(this))
                    .on('reset_data', this.onVariationReset.bind(this))
                    .on('click', '.reset_variations', this.onResetVariations.bind(this));

                // Escuchar cambios en los selectores de variación
                this.variationForm.find('.variations select').on('change', this.onVariationSelectChange.bind(this));
            }

            this.quantityInput.on('change', this.onQuantityChange.bind(this));
            
            // Agregar controles de cantidad personalizados
            this.quantityInput.closest('.quantity').on('click', '.plus, .minus', this.onQuantityButtonClick.bind(this));
        },

        onVariationSelectChange: function() {
            // Reiniciar la cantidad al cambiar una variación
            this.quantityInput.val(this.currentUnitsPerBox || 1);
        },

        onResetVariations: function() {
            // Reiniciar la cantidad cuando se resetean las variaciones
            this.quantityInput.val(1);
            this.currentUnitsPerBox = 0;
            $('.box-quantity-text, .box-pricing').hide();
        },

        onVariationFound: function(event, variation) {
            // Siempre asignar el precio de la variación
            this.currentPrice = parseFloat(variation.display_price);
            
            if (variation.enable_box_quantity === 'yes' && variation.units_per_box > 0) {
                this.currentUnitsPerBox = parseInt(variation.units_per_box);
                
                // Establecer la cantidad al mínimo de la nueva variación
                this.quantityInput.val(this.currentUnitsPerBox);
                
                this.updateQuantityStep(true);
                this.updatePriceDisplay();
                this.updateBoxQuantityText();
            } else {
                this.currentUnitsPerBox = 0;
                this.quantityInput.val(1);
                this.updateQuantityStep(false);
                
                // Mostrar solo la etiqueta "Cantidad:" sin información de cajas/unidades
                $('.box-quantity-text').html('<span class="quantity-label">Cantidad:</span>').show();
                
                // Mostrar precios unitario y total
                this.updatePriceDisplay();
            }
        },

        onVariationReset: function() {
            this.currentUnitsPerBox = 0;
            this.currentPrice = 0;
            this.quantityInput.val(1);
            this.updateQuantityStep(false);
            
            // Solo ocultar la información de cajas/unidades cuando se resetean las variaciones
            $('.box-quantity-text').hide();
            
            // Ocultar también los precios ya que no hay variación seleccionada
            $('.box-pricing').hide();
        },

        onQuantityChange: function() {
            if (this.currentUnitsPerBox > 0) {
                // Plugin activado: lógica de cantidades por caja
                var currentQty = parseInt(this.quantityInput.val());
                var adjustedQty = Math.max(Math.round(currentQty / this.currentUnitsPerBox) * this.currentUnitsPerBox, this.currentUnitsPerBox);
                
                if (currentQty !== adjustedQty) {
                    this.quantityInput.val(adjustedQty);
                }
                
                this.updateBoxQuantityText();
                this.updatePriceDisplay();
            } else {
                // Plugin desactivado: solo actualizar precios
                this.updatePriceDisplay();
            }
        },

        onQuantityButtonClick: function(e) {
            e.preventDefault();
            var $button = $(e.currentTarget);
            var $input = this.quantityInput;
            var currentValue = parseInt($input.val());
            var step = this.currentUnitsPerBox || 1;

            if ($button.hasClass('plus')) {
                $input.val(currentValue + step).trigger('change');
            } else if ($button.hasClass('minus')) {
                if (currentValue > step) {
                    $input.val(currentValue - step).trigger('change');
                }
            }
        },

        updateQuantityStep: function(useBox) {
            var step = useBox ? this.currentUnitsPerBox : 1;
            var min = useBox ? this.currentUnitsPerBox : 1;
            
            this.quantityInput
                .attr('step', step)
                .attr('min', min)
                .val(function(i, value) {
                    var currentVal = parseInt(value);
                    return Math.max(Math.ceil(currentVal / step) * step, min);
                });
        },

        formatPrice: function(price) {
            return price.toFixed(2).replace('.', ',');
        },

        updatePriceDisplay: function() {
            var quantity = parseInt(this.quantityInput.val()) || 0;
            var unitPrice = this.currentPrice;
            
            // Validaciones de seguridad
            if (!unitPrice || isNaN(unitPrice) || unitPrice <= 0) {
                $('.box-pricing').hide();
                return;
            }
            
            if (quantity <= 0) {
                $('.box-pricing').hide();
                return;
            }
            
            // Actualizar precio unitario
            $('.box-pricing .unit-price .amount').text(this.formatPrice(unitPrice));
            
            // Actualizar precio total
            var totalPrice = unitPrice * quantity;
            $('.box-pricing .total-price .amount').text(this.formatPrice(totalPrice));
            
            $('.box-pricing').show();
        },

        updateBoxQuantityText: function() {
            if (this.currentUnitsPerBox > 0) {
                var quantity = parseInt(this.quantityInput.val());
                var boxCount = quantity / this.currentUnitsPerBox;
                
                // Obtener los textos personalizados
                var $form = this.isVariable ? $('.variations_form') : $('form.cart');
                var unitText = boxCount > 1 ? 
                    $form.data('box_unit_plural') || 'cajas' : 
                    $form.data('box_unit_singular') || 'caja';
                
                var text = '<span class="quantity-label">Cantidad:</span> <span class="box-info">' + 
                          boxCount + ' ' + unitText + ' (' + quantity + ' unidades)</span>';
                $('.box-quantity-text').html(text).show();
            }
        }
    };

    // Inicializar lógica para página de producto
    QuantitiesPerBoxProduct.init();


    // Lógica para el carrito
    var CartQuantitiesPerBox = {
        init: function() {
            // Inicializar y reinicializar después de actualizaciones AJAX
            this.initializeCartControls();
            
            // Agregar listener para actualizaciones AJAX del carrito
            $(document.body).on('updated_cart_totals', this.initializeCartControls.bind(this));
            $(document.body).on('updated_wc_div', this.initializeCartControls.bind(this));
        },

        initializeCartControls: function() {
            this.cartForm = $('.woocommerce-cart-form');
            if (!this.cartForm.length) return;

            // Seleccionar inputs de cantidad con data-enable_box_quantity
            this.quantityInputs = this.cartForm.find('input.qty[data-enable_box_quantity="yes"]');

            if (!this.quantityInputs.length) return;

            // Remover eventos anteriores para evitar duplicados
            this.cartForm.off('click.quantityButtons', '.plus, .minus');
            this.quantityInputs.off('change.boxQuantity');

            // Aplicar a cada input la lógica de actualización
            this.quantityInputs.each(function() {
                CartQuantitiesPerBox.updateQuantityStep($(this));
            });

            // Escuchar cambios en +/-
            this.cartForm.on('click.quantityButtons', '.plus, .minus', function(e) {
                e.preventDefault();
                var button = $(this);
                var input = button.closest('.quantity').find('input.qty[data-enable_box_quantity="yes"]');
                if (!input.length) return;

                var step = parseInt(input.data('units_per_box')) || 1;
                var oldVal = parseInt(input.val());
                var newVal = oldVal;

                if (button.hasClass('plus')) {
                    newVal = oldVal + step;
                } else {
                    newVal = oldVal - step;
                    newVal = Math.max(step, newVal);
                }

                input.val(newVal).trigger('change');
            });

            this.quantityInputs.on('change.boxQuantity', function() {
                var input = $(this);
                var step = parseInt(input.data('units_per_box')) || 1;
                var currentQty = parseInt(input.val());
                var adjustedQty = Math.max(Math.round(currentQty / step) * step, step);

                if (currentQty !== adjustedQty) {
                    input.val(adjustedQty);
                }

                var cart_item_row = input.closest('.cart_item');
                var boxInfo = cart_item_row.find('.product-name .box-quantity-info');
                if (boxInfo.length && step > 0) {
                    var boxes = adjustedQty / step;
                    var unitText = boxes > 1 ? 
                        boxInfo.data('box_unit_plural') || 'cajas' : 
                        boxInfo.data('box_unit_singular') || 'caja';
                    
                    var boxText = 'Cantidad: ' + boxes + ' ' + unitText + ' (' + adjustedQty + ' unidades)';
                    boxInfo.text(boxText);
                }
            });
        },

        updateQuantityStep: function(input) {
            var unitsPerBox = parseInt(input.data('units_per_box')) || 1;
            input.attr('step', unitsPerBox);
            input.attr('min', unitsPerBox);
            var currentVal = parseInt(input.val()) || unitsPerBox;
            input.val(Math.max(Math.ceil(currentVal / unitsPerBox) * unitsPerBox, unitsPerBox));
        }
    };

    CartQuantitiesPerBox.init();

});
