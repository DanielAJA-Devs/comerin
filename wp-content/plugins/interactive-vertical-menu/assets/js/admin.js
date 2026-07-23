/**
 * Interactive Vertical Menu - Admin JavaScript
 * 
 * Maneja la funcionalidad del selector de medios para los iconos de menú
 */
jQuery(document).ready(function($) {
    // Función para inicializar el selector de medios
    function initMediaUploader(itemId) {
        // Crear una nueva instancia del selector de medios para cada elemento
        const mediaFrame = wp.media({
            title: ivmAdminL10n.selectImage || 'Seleccionar imagen',
            button: {
                text: ivmAdminL10n.useThisImage || 'Usar esta imagen'
            },
            multiple: false,
            library: {
                type: ['image/svg+xml', 'image/png', 'image/jpeg', 'image/gif']
            }
        });
        
        // Cuando se selecciona una imagen
        mediaFrame.on('select', function() {
            const attachment = mediaFrame.state().get('selection').first().toJSON();
            
            // Actualizar el campo oculto con el ID de la imagen
            $('#edit-menu-item-icon-id-' + itemId).val(attachment.id);
            
            // Mostrar la previsualización de la imagen
            const $previewContainer = $('#edit-menu-item-icon-id-' + itemId).closest('.ivm-menu-icon-field').find('.ivm-icon-preview');
            $previewContainer.html('<img src="' + attachment.url + '" style="max-width: 100%; height: auto;">');
            
            // Mostrar el botón de eliminar
            $('#edit-menu-item-icon-id-' + itemId).closest('.ivm-menu-icon-field').find('.ivm-remove-icon').show();
            
            // Eliminar cualquier aviso de SVG antiguo
            $('#edit-menu-item-icon-id-' + itemId).closest('.ivm-menu-icon-field').find('.ivm-notice').hide();
            
            // Cerrar y limpiar la instancia del media frame
            mediaFrame.close();
        });
        
        // Abrir el selector de medios
        mediaFrame.open();
    }
    
    // Evento para el botón de subir imagen
    $(document).on('click', '.ivm-upload-icon', function(e) {
        e.preventDefault();
        const itemId = $(this).data('item-id');
        initMediaUploader(itemId);
    });
    
    // Evento para el botón de eliminar imagen
    $(document).on('click', '.ivm-remove-icon', function(e) {
        e.preventDefault();
        const itemId = $(this).data('item-id');
        
        // Limpiar el campo oculto
        $('#edit-menu-item-icon-id-' + itemId).val('');
        
        // Limpiar la previsualización
        $('#edit-menu-item-icon-id-' + itemId).closest('.ivm-menu-icon-field').find('.ivm-icon-preview').empty();
        
        // Ocultar el botón de eliminar
        $(this).hide();
    });
});
