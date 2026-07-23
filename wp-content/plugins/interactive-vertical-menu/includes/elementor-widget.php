<?php
if (!defined('ABSPATH')) {
    exit;
}

class Interactive_Vertical_Menu_Widget extends \Elementor\Widget_Base {
    public function get_name() {
        return 'interactive_vertical_menu';
    }

    public function get_title() {
        return __('Interactive Vertical Menu', 'interactive-vertical-menu');
    }

    public function get_icon() {
        return 'eicon-nav-menu';
    }

    public function get_categories() {
        return ['general'];
    }

    protected function register_controls() {
        // Menu Section
        $this->start_controls_section(
            'section_menu',
            [
                'label' => __('Menu Settings', 'interactive-vertical-menu'),
                'tab' => \Elementor\Controls_Manager::TAB_CONTENT,
            ]
        );

        $menus = wp_get_nav_menus();
        $menu_options = [];
        foreach ($menus as $menu) {
            $menu_options[$menu->term_id] = $menu->name;
        }

        $this->add_control(
            'menu_id',
            [
                'label' => __('Select Menu', 'interactive-vertical-menu'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => $menu_options,
                'default' => array_key_first($menu_options),
            ]
        );

        $this->add_control(
            'theme',
            [
                'label' => __('Theme', 'interactive-vertical-menu'),
                'type' => \Elementor\Controls_Manager::SELECT,
                'options' => [
                    'default' => __('Default', 'interactive-vertical-menu'),
                    'dark' => __('Dark', 'interactive-vertical-menu'),
                ],
                'default' => 'default',
            ]
        );

        $this->end_controls_section();

        // Style Section
        $this->start_controls_section(
            'section_style',
            [
                'label' => __('Style', 'interactive-vertical-menu'),
                'tab' => \Elementor\Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'menu_background',
            [
                'label' => __('Menu Background', 'interactive-vertical-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .ivm-menu' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_control(
            'text_color',
            [
                'label' => __('Text Color', 'interactive-vertical-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .ivm-menu-link' => 'color: {{VALUE}}',
                ],
            ]
        );

        $this->add_control(
            'hover_background',
            [
                'label' => __('Hover Background', 'interactive-vertical-menu'),
                'type' => \Elementor\Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .ivm-menu-link:hover' => 'background-color: {{VALUE}}',
                ],
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'menu_typography',
                'label' => __('Typography', 'interactive-vertical-menu'),
                'selector' => '{{WRAPPER}} .ivm-menu-link',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        
        if (empty($settings['menu_id'])) {
            echo __('Please select a menu', 'interactive-vertical-menu');
            return;
        }

        $menu_args = array(
            'menu' => $settings['menu_id'],
            'container' => 'nav',
            'container_class' => 'ivm-container',
            'menu_class' => 'ivm-menu',
            'echo' => false,
            'items_wrap' => '<ul id="%1$s" class="%2$s">%3$s</ul>',
            'walker' => new Interactive_Vertical_Menu_Walker(),
        );

        if (!empty($settings['theme']) && $settings['theme'] !== 'default') {
            $menu_args['container_class'] .= ' ivm-theme-' . $settings['theme'];
        }

        echo wp_nav_menu($menu_args);
    }
}
