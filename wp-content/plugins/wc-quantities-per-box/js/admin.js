jQuery(function($) {
    // Manejar la visibilidad de los campos de unidades por caja en variaciones
    function handleVariationBoxQuantityFields() {
        $('.variable_box_quantity_fields').each(function() {
            var $container = $(this);
            var $checkbox = $container.find('input[id^="enable_box_quantity_"]');
            var $unitsField = $container.find('input[id^="units_per_box_"]').closest('.form-row');

            function updateVisibility() {
                if ($checkbox.is(':checked')) {
                    $unitsField.show();
                } else {
                    $unitsField.hide();
                }
            }

            $checkbox.on('change', updateVisibility);
            updateVisibility(); // Inicializar estado
        });
    }

    // Inicializar en carga y cuando se añaden nuevas variaciones
    handleVariationBoxQuantityFields();
    $(document).on('woocommerce_variations_loaded woocommerce_variation_added', handleVariationBoxQuantityFields);

    // Manejar la visibilidad de los campos en productos simples
    var $simpleEnableCheckbox = $('#_enable_box_quantity');
    var $simpleUnitsField = $('#_units_per_box').closest('.form-field');

    function updateSimpleFieldsVisibility() {
        if ($simpleEnableCheckbox.is(':checked')) {
            $simpleUnitsField.show();
        } else {
            $simpleUnitsField.hide();
        }
    }

    $simpleEnableCheckbox.on('change', updateSimpleFieldsVisibility);
    updateSimpleFieldsVisibility(); // Inicializar estado
});
