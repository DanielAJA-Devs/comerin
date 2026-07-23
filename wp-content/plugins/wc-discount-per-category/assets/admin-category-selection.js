/**
 * Script para manejo inteligente de selección de categorías jerárquicas
 * WC Discount Per Category Plugin
 */

jQuery(document).ready(function($) {
    
    /**
     * Inicializar la funcionalidad de selección inteligente
     */
    function initCategorySelection() {
        // Manejar cambios en checkboxes de categorías
        $(document).on('change', '.category-input', function() {
            const checkbox = $(this);
            const termId = checkbox.data('term-id');
            const isChecked = checkbox.is(':checked');
            
            // Obtener el contenedor de la fila actual
            const currentRow = checkbox.closest('.total-price-discount-row');
            
            if (checkbox.hasClass('parent-category')) {
                // Es una categoría padre - manejar hijos SOLO en esta fila
                handleParentCategoryChange(termId, isChecked, currentRow);
            } else {
                // Es una categoría hija - actualizar estado del padre SOLO en esta fila
                updateParentCategoryState(checkbox, currentRow);
            }
            
            // Actualizar estilos visuales SOLO en esta fila
            updateCategoryStyles(currentRow);
        });
        
        // Inicializar estados al cargar la página para todas las filas
        $('.total-price-discount-row').each(function() {
            updateCategoryStyles($(this));
        });
    }
    
    /**
     * Manejar cambio en categoría padre
     */
    function handleParentCategoryChange(parentTermId, isChecked, currentRow) {
        // Encontrar todas las subcategorías de este padre SOLO en la fila actual
        const childCheckboxes = currentRow.find(`.category-input[data-parent="${parentTermId}"]`);
        
        // Seleccionar/deseleccionar todas las subcategorías
        childCheckboxes.each(function() {
            const childCheckbox = $(this);
            childCheckbox.prop('checked', isChecked);
            
            // Si esta subcategoría también es padre, manejar sus hijos recursivamente
            if (childCheckbox.hasClass('parent-category')) {
                const childTermId = childCheckbox.data('term-id');
                handleParentCategoryChange(childTermId, isChecked, currentRow);
            }
        });
    }
    
    /**
     * Actualizar estado de categoría padre basado en sus hijos
     */
    function updateParentCategoryState(childCheckbox, currentRow) {
        const parentId = childCheckbox.data('parent');
        
        if (parentId && parentId !== '0') {
            const parentCheckbox = currentRow.find(`.category-input[data-term-id="${parentId}"]`);
            
            if (parentCheckbox.length) {
                const siblings = currentRow.find(`.category-input[data-parent="${parentId}"]`);
                const checkedSiblings = siblings.filter(':checked');
                
                if (checkedSiblings.length === 0) {
                    // Ningún hijo seleccionado
                    parentCheckbox.prop('checked', false);
                    parentCheckbox.prop('indeterminate', false);
                } else if (checkedSiblings.length === siblings.length) {
                    // Todos los hijos seleccionados
                    parentCheckbox.prop('checked', true);
                    parentCheckbox.prop('indeterminate', false);
                } else {
                    // Algunos hijos seleccionados (estado intermedio)
                    parentCheckbox.prop('checked', false);
                    parentCheckbox.prop('indeterminate', true);
                }
                
                // Recursivamente actualizar el padre del padre
                updateParentCategoryState(parentCheckbox, currentRow);
            }
        }
    }
    
    /**
     * Actualizar estilos visuales basados en el estado de selección
     */
    function updateCategoryStyles(currentRow) {
        // Si no se especifica una fila, actualizar todas
        const targetContainer = currentRow || $(document);
        
        targetContainer.find('.category-checkbox').each(function() {
            const label = $(this);
            const checkbox = label.find('.category-input');
            
            // Remover clases de estado previas
            label.removeClass('selected partially-selected');
            
            if (checkbox.is(':checked')) {
                label.addClass('selected');
            } else if (checkbox.prop('indeterminate')) {
                label.addClass('partially-selected');
            }
        });
    }
    
    /**
     * Manejar la adición de nuevas filas de descuento
     */
    function handleNewDiscountRows() {
        $(document).on('click', '.add-total-price-discount', function() {
            // Esperar un momento para que se añada la nueva fila
            setTimeout(function() {
                initCategorySelection();
            }, 100);
        });
    }
    
    /**
     * Funciones de utilidad para debugging
     */
    function logCategoryHierarchy() {

        $('.category-input').each(function() {
            const checkbox = $(this);
            const level = checkbox.data('level');
            const termId = checkbox.data('term-id');
            const parent = checkbox.data('parent');
            const name = checkbox.closest('.category-checkbox').find('.category-name').text().trim();
            const indent = '  '.repeat(level);
            

        });
    }
    
    /**
     * Inicializar todo
     */
    initCategorySelection();
    handleNewDiscountRows();
    
    // Función global para debugging (opcional)
    window.wcdpcDebugCategories = logCategoryHierarchy;
    

});
