jQuery(document).ready(function($) {
    class InteractiveVerticalMenu {
        constructor(options = {}) {
            this.options = {
                menuWrapper: '.ivm-menu-wrapper',
                triggerButton: '.ivm-trigger-button',
                menuContainer: '.ivm-container',
                menuItemClass: '.ivm-menu-item',
                hasChildrenClass: 'ivm-has-children',
                activeClass: 'ivm-active',
                submenuClass: '.ivm-submenu',
                overlayClass: '.ivm-overlay',
                ...options
            };

            // Si se proporciona un elemento específico, lo usamos como wrapper
            if (options.element) {
                this.menuWrapper = $(options.element);
            } else {
                this.menuWrapper = $(this.options.menuWrapper);
            }
            
            this.triggerButton = this.menuWrapper.find(this.options.triggerButton);
            this.menuContainer = this.menuWrapper.find(this.options.menuContainer);
            this.overlay = this.menuWrapper.find(this.options.overlayClass);

            this.init();
        }

        init() {
            this.bindEvents();
            this.setupSubmenuWrappers();
            this.addOrderClasses();
        }

        addOrderClasses() {
            // Seleccionar solo los li hijos directos del menú principal
            $('#menu-categorias-de-productos-2 > li').each(function(index) {
                const orderClass = 'menu-item-' + (index + 1);
                $(this).addClass(orderClass);
            });
        }

        setupSubmenuWrappers() {
        const self = this;
        
        // Calculamos la altura óptima para los submenús una sola vez para consistencia
        const submenuHeight = 800; // Altura en pixeles que hemos definido en CSS
        
        // Establecer la variable CSS personalizada para la altura en el menú
        this.menuWrapper.css({
            '--submenu-height': submenuHeight + 'px'
        });
        
        // Obtener todos los elementos de nivel 0 (menú principal)
        const level0Items = this.menuWrapper.find('.ivm-menu > .ivm-menu-item');
        
        // Mapeo para almacenar el índice de cada elemento del menú principal
        const menuItemIndexMap = new Map();
        
        // Asignar índices a cada elemento del menú principal
        level0Items.each(function(index) {
            menuItemIndexMap.set($(this)[0], index);
        });
        
        this.menuWrapper.find(this.options.submenuClass).each(function() {
            const $submenu = $(this);
            const $menuItem = $submenu.parent();
            const menuTitle = $menuItem.find('> a').text();
            const level = self.getMenuLevel($menuItem);
            
            // Envolvemos el submenu en su contenedor con clase de nivel
            $submenu.wrap('<div class="ivm-submenu-wrapper ivm-level-' + level + '"></div>');
            const $wrapper = $submenu.parent();
            
            // Calculamos la posición top para todos los niveles
            let topPosition = -64; // Valor base para el primer elemento
            
            // Obtenemos el índice del elemento dentro de su contenedor padre
            // Esto funciona para cualquier nivel, no solo el nivel 1
            const siblings = $menuItem.parent().children('.ivm-menu-item');
            let itemIndex = 0;
            
            // Encontrar el índice del elemento actual entre sus hermanos
            siblings.each(function(index) {
                if ($(this)[0] === $menuItem[0]) {
                    itemIndex = index;
                    return false; // Salir del bucle each
                }
            });
            
            // Calculamos el top según el índice: primer elemento -64px, segundo -132px, etc.
            topPosition = -64 - (itemIndex * 64);
            
            // Aplicamos la posición top directamente al wrapper
            $wrapper.css('top', topPosition + 'px');
            
            // Guardamos el índice como atributo data para debugging si fuera necesario
            $wrapper.attr('data-item-index', itemIndex);
            
            const $menuLevel = $('<div class="ivm-menu-level"></div>');
            
            // Crear el botón de volver con el icono chevron
            const $backButton = $('<span class="ivm-back-button ivm-mobile-only"></span>');
            $backButton.html('<svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>');
            
            const $title = $('<div class="ivm-menu-title"></div>');
            $title.append($backButton).append(menuTitle);
            
            $submenu.before($title);
            $submenu.wrap($menuLevel);
        });
    }

        getMenuLevel($menuItem) {
            let level = 1;
            let $parent = $menuItem.parent().closest('.ivm-menu-item');
            while ($parent.length) {
                level++;
                $parent = $parent.parent().closest('.ivm-menu-item');
            }
            return level;
        }

        bindEvents() {
        this.triggerButton.on('click', (e) => {
            e.preventDefault();
            e.stopPropagation(); // Evitar propagación para no afectar otros menús
            const wrapper = this.menuWrapper;
            const buttonRect = this.triggerButton[0].getBoundingClientRect();
            
            // Establecer la posición del botón como variable CSS personalizada
            wrapper.css('--button-bottom-position', buttonRect.bottom + 'px');
            
            // Cerrar todos los demás menús antes de abrir este
            $('.ivm-menu-wrapper').not(wrapper).each(function() {
                const menuInstance = $(this).data('menuInstance');
                if (menuInstance) {
                    menuInstance.closeMenu();
                }
            });
            
            this.toggleMenu();
        });

        // Configurar eventos para desktop (hover) y móvil (click)
        this.setupDesktopEvents();
        this.setupMobileEvents();
            
            // Evento de clic para el botón de volver en móvil
            this.menuWrapper.on('click', '.ivm-back-button', (e) => {
                e.preventDefault();
                e.stopPropagation();
                
                // Encontrar el wrapper del submenú actual
                const $currentSubmenuWrapper = $(e.currentTarget).closest('.ivm-submenu-wrapper');
                
                // Remover la clase activa para ocultar este nivel
                $currentSubmenuWrapper.parent().removeClass('ivm-active');
            });

            // Evento para cerrar el menú al hacer clic fuera
            $(document).on('click', (e) => {
                // Verificar si el menú está abierto
                if (this.menuContainer.hasClass(this.options.activeClass)) {
                    // Si se hace clic fuera del menú wrapper o en el overlay
                    if (!this.menuWrapper.is(e.target) && this.menuWrapper.has(e.target).length === 0) {
                        this.closeMenu();
                    }
                }
            });
            
            // Evento específico para el overlay - cerrar al hacer clic en él
            this.overlay.on('click', (e) => {
                // Solo cerrar si se hace clic directamente en el overlay, no en sus hijos
                if (e.target === this.overlay[0]) {
                    this.closeMenu();
                }
            });
        }

        toggleMenu() {
            this.triggerButton.toggleClass(this.options.activeClass);
            this.menuContainer.toggleClass(this.options.activeClass);

            // Simplemente alternar la clase activa del overlay
            this.overlay.toggleClass('ivm-overlay-active');
        }

        closeMenu() {
            this.triggerButton.removeClass(this.options.activeClass);
            this.menuContainer.removeClass(this.options.activeClass);

            // Quitar la clase activa del overlay para ocultarlo
            this.overlay.removeClass('ivm-overlay-active');
            
            this.menuWrapper.find('.' + this.options.hasChildrenClass).removeClass(this.options.activeClass);
        }

        setupDesktopEvents() {
            // Eventos hover para los items del menú (solo en desktop)
            this.menuWrapper.find('.ivm-has-children').on({
                mouseenter: function() {
                    // Solo aplicar en desktop
                    if (window.innerWidth > 768) {
                        $(this).addClass('ivm-active');
                    }
                },
                mouseleave: function() {
                    // Solo aplicar en desktop
                    if (window.innerWidth > 768) {
                        $(this).removeClass('ivm-active');
                        $(this).find('.ivm-has-children').removeClass('ivm-active');
                    }
                }
            });
        }

        setupMobileEvents() {
            // Remover cualquier event listener previo para evitar duplicados
            this.menuWrapper.off('click', '.ivm-menu-item > a');
            
            // Usar event delegation con captura para interceptar antes que otros handlers
            this.menuWrapper[0].addEventListener('click', function(e) {
                // Solo aplicar en móvil
                if (window.innerWidth <= 768) {
                    // Verificar si el elemento clicado es un enlace de menú
                    const target = e.target;
                    const link = target.closest('.ivm-menu-item > a');
                    
                    if (link) {
                        const $link = $(link);
                        const $parent = $link.parent();
                        
                        // Si el elemento tiene hijos, solo abrir submenú (NO navegar)
                        if ($parent.hasClass('ivm-has-children')) {
                            // Bloquear navegación de forma agresiva
                            e.preventDefault();
                            e.stopPropagation();
                            e.stopImmediatePropagation();
                            
                            // Abrir submenú
                            $parent.addClass('ivm-active');
                            
                            return false;
                        }
                        // Si NO tiene hijos, permitir navegación normal
                    }
                }
            }, true); // Usar capture phase para ejecutar antes que otros handlers
            
            // Handler adicional como respaldo para mayor compatibilidad
            this.menuWrapper.on('click', '.ivm-has-children > a', function(e) {
                if (window.innerWidth <= 768) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    
                    $(this).parent().addClass('ivm-active');
                    return false;
                }
            });
        }
    }

    // Initialize each menu separately
    const menuInstances = [];
    
    $('.ivm-menu-wrapper').each(function(index) {
        const menuInstance = new InteractiveVerticalMenu({
            element: this
        });
        
        // Guardar la instancia en el elemento para acceder a ella más tarde
        $(this).data('menuInstance', menuInstance);
        menuInstances.push(menuInstance);
        
        // Añadir un ID único si no tiene uno
        if (!$(this).attr('id')) {
            $(this).attr('id', 'ivm-menu-' + index);
        }
    });
    
    // Cerrar todos los menús al hacer scroll (solo en desktop o scroll fuera del menú)
    let scrollTimeout;
    $(window).on('scroll', function(e) {
        // Limpiar timeout anterior
        clearTimeout(scrollTimeout);
        
        // Usar un pequeño delay para evitar cierre accidental durante scroll rápido
        scrollTimeout = setTimeout(function() {
            // Solo cerrar en desktop (768px+) o si no hay menús abiertos en móvil
            if (window.innerWidth > 768) {
                // En desktop, cerrar siempre al hacer scroll
                menuInstances.forEach(function(instance) {
                    instance.closeMenu();
                });
            } else {
                // En móvil, verificar si el scroll es significativo (más de 50px)
                // y no está ocurriendo dentro de un menú activo
                let hasActiveMenu = false;
                $('.ivm-menu-wrapper').each(function() {
                    if ($(this).find('.ivm-container').hasClass('ivm-active')) {
                        hasActiveMenu = true;
                        return false; // Salir del bucle
                    }
                });
                
                // Si no hay menús activos en móvil, no hacer nada
                // Si hay menús activos, solo cerrar si el scroll es muy significativo
                if (hasActiveMenu) {
                    // Permitir scroll dentro del menú, solo cerrar en scroll muy grande
                    // (esto indica que el usuario está navegando fuera del área del menú)
                    const scrollTop = $(window).scrollTop();
                    if (Math.abs(scrollTop - (window.lastScrollTop || 0)) > 100) {
                        menuInstances.forEach(function(instance) {
                            instance.closeMenu();
                        });
                    }
                    window.lastScrollTop = scrollTop;
                }
            }
        }, 150); // Delay de 150ms para permitir scroll fluido
    });
});
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.ivm-back-button').forEach(function(btn) {
        btn.addEventListener('click', function() {
            // Aquí va tu lógica para volver atrás
            // Por ejemplo, ocultar el submenú actual y mostrar el anterior
            // Esto depende de cómo tengas estructurado el JS de los menús
        });
    });
});