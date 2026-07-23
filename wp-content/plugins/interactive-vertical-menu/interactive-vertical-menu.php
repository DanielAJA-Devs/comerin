<?php
/**
 * Plugin Name: Interactive Vertical Menu
 * Plugin URI: https://quantum-ams.com/
 * Description: A WordPress plugin that displays interactive vertical menus with hierarchical categories, fully compatible with Elementor.
 * Version: 1.0.0
 * Author: Samator79
 * Author URI: https://quantum-ams.com/
 * Text Domain: interactive-vertical-menu
 * Domain Path: /languages
 * License: GPL v2 or later
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('IVM_VERSION', '1.0.0');
define('IVM_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('IVM_PLUGIN_URL', plugin_dir_url(__FILE__));

// Incluir archivos necesarios
require_once IVM_PLUGIN_DIR . 'includes/menu-walker.php';

// Main plugin class
class Interactive_Vertical_Menu {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Verificar si Elementor está instalado y activado
        if (did_action('elementor/loaded')) {
            add_action('elementor/widgets/widgets_registered', array($this, 'register_elementor_widget'));
        }
        
        $this->init_hooks();
    }

    private function init_hooks() {
        add_action('plugins_loaded', array($this, 'load_plugin_textdomain'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_shortcode('interactive_vertical_menu', array($this, 'render_shortcode'));
    }

    public function load_plugin_textdomain() {
        load_plugin_textdomain(
            'interactive-vertical-menu',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages'
        );
    }

    public function enqueue_scripts() {
        wp_enqueue_style(
            'interactive-vertical-menu',
            IVM_PLUGIN_URL . 'assets/css/public.css',
            array(),
            IVM_VERSION
        );

        wp_enqueue_script(
            'interactive-vertical-menu',
            IVM_PLUGIN_URL . 'assets/js/public.js',
            array('jquery'),
            IVM_VERSION,
            true
        );

        wp_localize_script('interactive-vertical-menu', 'ivmAjax', array(
            'ajaxurl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ivm_nonce')
        ));
    }

    public function admin_enqueue_scripts($hook) {
        // Cargar en la página de configuración del plugin y en la página de menús de WordPress
        if ('toplevel_page_interactive-vertical-menu' !== $hook && 'nav-menus.php' !== $hook) {
            return;
        }

        // Cargar la API de medios de WordPress
        wp_enqueue_media();
        
        // Cargar estilos de administración
        wp_enqueue_style(
            'interactive-vertical-menu-admin',
            IVM_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            IVM_VERSION
        );

        // Cargar scripts de administración
        wp_enqueue_script(
            'interactive-vertical-menu-admin',
            IVM_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'media-upload'),
            IVM_VERSION,
            true
        );
        
        // Pasar traducciones y variables al script
        wp_localize_script(
            'interactive-vertical-menu-admin',
            'ivmAdminL10n',
            array(
                'selectImage' => __('Seleccionar imagen de icono', 'interactive-vertical-menu'),
                'useThisImage' => __('Usar esta imagen', 'interactive-vertical-menu'),
                'removeImage' => __('Eliminar imagen', 'interactive-vertical-menu'),
            )
        );
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Interactive Vertical Menu', 'interactive-vertical-menu'),
            __('Interactive Menu', 'interactive-vertical-menu'),
            'manage_options',
            'interactive-vertical-menu',
            array($this, 'render_admin_page'),
            'dashicons-menu',
            30
        );
    }

    public function render_admin_page() {
        require_once IVM_PLUGIN_DIR . 'templates/admin-page.php';
    }

    public function render_shortcode($atts) {
        // Asegurarse de que el walker está disponible
        if (!class_exists('Interactive_Vertical_Menu_Walker')) {
            return __('Error: Menu walker class not found.', 'interactive-vertical-menu');
        }

        ob_start();
        include IVM_PLUGIN_DIR . 'templates/menu-template.php';
        return ob_get_clean();
    }

    public function register_elementor_widget() {
        // Verificar que Elementor está instalado y activado
        if (!class_exists('\Elementor\Widget_Base')) {
            return;
        }

        // Cargar la clase del widget
        require_once IVM_PLUGIN_DIR . 'includes/elementor-widget.php';
        \Elementor\Plugin::instance()->widgets_manager->register_widget_type(new Interactive_Vertical_Menu_Widget());
    }
}

// Initialize plugin
function interactive_vertical_menu() {
    return Interactive_Vertical_Menu::get_instance();
}

interactive_vertical_menu();

// Activation hook
register_activation_hook(__FILE__, 'ivm_activate');
function ivm_activate() {
    // Create default options
    $default_options = array(
        'menu_id' => '',
        'theme' => 'default',
        'animation_speed' => 300,
        'colors' => array(
            'background' => '#ffffff',
            'text' => '#333333',
            'hover' => '#f0f0f0'
        )
    );
    add_option('ivm_options', $default_options);
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'ivm_deactivate');
function ivm_deactivate() {
    // Cleanup if necessary
}

// Añadir campo personalizado al menú para subir imagen
function ivm_add_menu_icon_field($item_id, $item) {
    $menu_icon_id = get_post_meta($item_id, '_menu_item_icon_id', true);
    $menu_icon_url = '';
    $has_image = false;
    
    if (!empty($menu_icon_id)) {
        $image_attributes = wp_get_attachment_image_src($menu_icon_id, 'thumbnail');
        if ($image_attributes) {
            $menu_icon_url = $image_attributes[0];
            $has_image = true;
        }
    }
    
    // Verificar si existe el antiguo campo SVG para migración
    $old_svg_icon = get_post_meta($item_id, '_menu_item_icon_svg', true);
    ?>
    <div class="ivm-menu-icon-field description-wide" style="margin: 5px 0;">
        <label for="edit-menu-item-icon-<?php echo $item_id; ?>">
            <?php _e('Icono del menú (SVG o PNG)', 'interactive-vertical-menu'); ?><br>
            <div class="ivm-media-buttons" style="margin: 10px 0;">
                <input type="hidden" 
                       id="edit-menu-item-icon-id-<?php echo $item_id; ?>" 
                       name="menu-item-icon-id[<?php echo $item_id; ?>]" 
                       value="<?php echo esc_attr($menu_icon_id); ?>">
                
                <button type="button" 
                        class="button ivm-upload-icon" 
                        data-item-id="<?php echo $item_id; ?>">
                    <?php _e('Seleccionar imagen', 'interactive-vertical-menu'); ?>
                </button>
                
                <button type="button" 
                        class="button ivm-remove-icon" 
                        data-item-id="<?php echo $item_id; ?>" 
                        style="<?php echo !$has_image ? 'display:none;' : ''; ?>">
                    <?php _e('Eliminar imagen', 'interactive-vertical-menu'); ?>
                </button>
            </div>
            
            <div class="ivm-icon-preview" style="margin: 10px 0; max-width: 100px;">
                <?php if ($has_image): ?>
                    <img src="<?php echo esc_url($menu_icon_url); ?>" style="max-width: 100%; height: auto;">
                <?php endif; ?>
            </div>
            
            <?php if (!empty($old_svg_icon)): ?>
                <div class="ivm-notice" style="background: #fff8e5; padding: 10px; border-left: 4px solid #ffb900;">
                    <?php _e('Se ha detectado un icono SVG antiguo. Por favor, sube una nueva imagen para reemplazarlo.', 'interactive-vertical-menu'); ?>
                </div>
            <?php endif; ?>
        </label>
    </div>
    <?php
}
add_action('wp_nav_menu_item_custom_fields', 'ivm_add_menu_icon_field', 10, 2);

// Guardar el campo personalizado de icono
function ivm_save_menu_icon_field($menu_id, $menu_item_db_id) {
    // Guardar el ID de la imagen
    if (isset($_POST['menu-item-icon-id'][$menu_item_db_id])) {
        $icon_id = absint($_POST['menu-item-icon-id'][$menu_item_db_id]);
        
        if ($icon_id > 0) {
            // Verificar que el adjunto existe y pertenece al usuario actual
            $attachment = get_post($icon_id);
            if ($attachment && $attachment->post_type === 'attachment') {
                update_post_meta($menu_item_db_id, '_menu_item_icon_id', $icon_id);
            }
        } else {
            // Si el ID es 0, eliminar el meta
            delete_post_meta($menu_item_db_id, '_menu_item_icon_id');
        }
    }
    
    // Mantener compatibilidad con versiones anteriores - eliminar el SVG antiguo si existe un nuevo icono
    if (isset($_POST['menu-item-icon-id'][$menu_item_db_id]) && absint($_POST['menu-item-icon-id'][$menu_item_db_id]) > 0) {
        delete_post_meta($menu_item_db_id, '_menu_item_icon_svg');
    }
}
add_action('wp_update_nav_menu_item', 'ivm_save_menu_icon_field', 10, 2);
