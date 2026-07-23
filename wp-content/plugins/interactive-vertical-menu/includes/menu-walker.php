<?php
if (!defined('ABSPATH')) {
    exit;
}

class Interactive_Vertical_Menu_Walker extends Walker_Nav_Menu {
    public function start_lvl(&$output, $depth = 0, $args = array()) {
        $indent = str_repeat("\t", $depth);
        $output .= "\n$indent<ul class=\"ivm-submenu\">\n";
    }

    public function start_el(&$output, $item, $depth = 0, $args = array(), $id = 0) {
        $indent = ($depth) ? str_repeat("\t", $depth) : '';
        $classes = empty($item->classes) ? array() : (array) $item->classes;
        
        // Añadir clase para elementos de primer nivel
        if ($depth === 0) {
            $classes[] = 'ivm-top-level-item';
        }
        
        $classes[] = 'ivm-menu-item';

        // Check if item has children
        if (in_array('menu-item-has-children', $classes)) {
            $classes[] = 'ivm-has-children';
        }

        // Check if item is current or parent is current
        if (in_array('current-menu-item', $classes) || in_array('current-menu-parent', $classes)) {
            $classes[] = 'ivm-active';
        }

        $class_names = join(' ', apply_filters('nav_menu_css_class', array_filter($classes), $item, $args, $depth));
        $class_names = $class_names ? ' class="' . esc_attr($class_names) . '"' : '';
        
        $id = apply_filters('nav_menu_item_id', 'menu-item-'. $item->ID, $item, $args, $depth);
        $id = $id ? ' id="' . esc_attr($id) . '"' : '';
        
        $output .= $indent . '<li' . $id . $class_names .'>';
        
        $atts = array();
        $atts['title']  = !empty($item->attr_title) ? $item->attr_title : '';
        $atts['target'] = !empty($item->target) ? $item->target : '';
        $atts['rel']    = !empty($item->xfn) ? $item->xfn : '';
        $atts['href']   = !empty($item->url) ? $item->url : '';
        $atts['class']  = 'ivm-menu-link';  // Restaurando la clase del enlace
        
        $atts = apply_filters('nav_menu_link_attributes', $atts, $item, $args, $depth);
        
        $attributes = '';
        foreach ($atts as $attr => $value) {
            if (!empty($value)) {
                $value = ('href' === $attr) ? esc_url($value) : esc_attr($value);
                $attributes .= ' ' . $attr . '="' . $value . '"';
            }
        }
        
        // Obtener el icono (imagen o SVG) del campo personalizado
        $icon_html = '';
        if ($depth === 0) {
            // Primero intentar obtener la imagen nueva
            $menu_icon_id = get_post_meta($item->ID, '_menu_item_icon_id', true);
            
            if (!empty($menu_icon_id)) {
                // Obtener la URL de la imagen
                $image_attributes = wp_get_attachment_image_src($menu_icon_id, 'thumbnail');
                
                if ($image_attributes) {
                    $icon_url = esc_url($image_attributes[0]);
                    $icon_html = '<span class="ivm-menu-icon"><img src="' . $icon_url . '" alt="" /></span>';
                }
            } else {
                // Si no hay imagen nueva, intentar con el SVG antiguo para compatibilidad
                $menu_icon_svg = get_post_meta($item->ID, '_menu_item_icon_svg', true);
                if (!empty($menu_icon_svg)) {
                    $icon_html = '<span class="ivm-menu-icon">' . $menu_icon_svg . '</span>';
                }
            }
        }
        
        $title = apply_filters('the_title', $item->title, $item->ID);
        $title = apply_filters('nav_menu_item_title', $title, $item, $args, $depth);
        
        $item_output = $args->before;
        $item_output .= '<a'. $attributes .'>';
        $item_output .= $icon_html; // Añadir el icono (imagen o SVG) antes del título
        $item_output .= $args->link_before . $title . $args->link_after;
        $item_output .= '</a>';
        $item_output .= $args->after;
        
        $output .= apply_filters('walker_nav_menu_start_el', $item_output, $item, $depth, $args);
    }
}
