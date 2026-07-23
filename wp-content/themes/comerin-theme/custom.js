// Cierra automaticamente el modal de los avisos de woocommerce
document.addEventListener("DOMContentLoaded", function () {
    if (document.body.classList.contains("woocommerce-cart")) {
        return; // Detiene la ejecución si está en la página del carrito
    }

    const observer = new MutationObserver((mutationsList) => {
        for (const mutation of mutationsList) {
            if (mutation.type === "childList") {
                const modal = document.querySelector(".ttt-pnwc-wrapper");
                if (modal && modal.offsetParent !== null) { // Verifica si es visible
                    setTimeout(() => {
                        const closeButton = modal.querySelector(".ttt-pnwc-close");
                        if (closeButton) {
                            closeButton.click();
                        }
                    }, 3000);
                }
            }
        }
    });

    observer.observe(document.body, { childList: true, subtree: true });
});


//Reemplaza el precio en las categorias seleccionadas y lo toma desde precio mostrado en pantalla 
//por el plugin WooCommerce Dynamic Pricing & Discount
// VERSIÓN ANTERIOR (con precio tachado y badge de descuento)
/*
document.addEventListener("DOMContentLoaded", function () {
  console.log("DOM cargado");

  // Verificar categorías permitidas
  const categoriasPermitidas = [1810, 1901];
  if (typeof wcdpc_ajax === "undefined" || !wcdpc_ajax.product_categories) {
    console.log("wcdpc_ajax no está definido o no contiene product_categories.");
    return;
  }

  const categoriasProducto = wcdpc_ajax.product_categories;
  const perteneceCategoria = categoriasProducto.some(cat => categoriasPermitidas.includes(cat));
  if (!perteneceCategoria) {
    console.log("El producto no pertenece a las categorías permitidas.");
    return;
  }
  console.log("Producto pertenece a las categorías permitidas.");

  // Variables globales necesarias
  let previousUnitPrice = null; // Precio anterior (para mostrar tachado)
  let lastValidPrices = {
    unit: null,
    total: null
  };
  let ourUpdate = false;
  let updateTimeout = null;
  let observerActive = true;

  // Función para obtener elementos DOM
  function getElements() {
    return {
      unitPriceWrapper: document.querySelector(".box-pricing .unit-price .price-wrapper"),
      totalPriceWrapper: document.querySelector(".box-pricing .total-price .price-wrapper"),
      quantityInput: document.querySelector(".quantity input.qty"),
      priceUpdateSection: document.querySelector(".rightpress_product_price_live_update")
    };
  }

  // Función para ocultar elementos
  function ocultarElementos() {
    const elementos = document.querySelectorAll(".rightpress_product_price_live_update, .rightpress_clear_both");
    elementos.forEach(el => {
      if (el.style.display !== "none") {
        el.style.display = "none";
      }
    });
  }

  // Función para capturar precio actual antes de cambiarlo
  function capturarPrecioAnterior() {
    const elements = getElements();
    if (!elements.unitPriceWrapper) return;
    
    const amount = elements.unitPriceWrapper.querySelector(".amount");
    if (amount && amount.textContent.trim()) {
      const precioActual = parseFloat(amount.textContent.trim().replace(/\./g, '').replace(',', '.'));
      if (!isNaN(precioActual)) {
        previousUnitPrice = precioActual;
        console.log("Precio anterior capturado:", previousUnitPrice);
      }
    }
  }

  // Función para crear elemento de precio anterior si no existe
  function crearElementoPrecioAnterior(wrapper, className, amount) {
    let element = wrapper.querySelector("." + className);
    if (!element) {
      element = document.createElement("span");
      element.className = className;
      if (amount) wrapper.insertBefore(element, amount);
    }
    return element;
  }

  // Función para actualizar y mantener los precios (con debouncing)
  function actualizarPrecios() {
    if (updateTimeout) {
      clearTimeout(updateTimeout);
    }
    
    updateTimeout = setTimeout(() => {
      realizarActualizacionPrecios();
    }, 50);
  }

  function realizarActualizacionPrecios() {
    const elements = getElements();
    if (!elements.priceUpdateSection) {
      console.log("No se encontró priceUpdateSection");
      return;
    }

    const bdi = elements.priceUpdateSection.querySelector("bdi");
    if (!bdi) {
      console.log("No se encontró elemento bdi");
      return;
    }

    const precioTexto = bdi.textContent.trim();
    console.log("Precio detectado en bdi:", precioTexto);
    
    // Parsear correctamente formato europeo (1.587,10 = 1587.10)
    const precioSinMoneda = precioTexto.split(" ")[0]; // "1.587,10"
    // Remover puntos (separadores de miles) y cambiar coma por punto (decimal)
    const precioFormateado = precioSinMoneda.replace(/\./g, '').replace(',', '.');
    const precioBase = parseFloat(precioFormateado);
    
    if (!precioBase || isNaN(precioBase)) {
      console.log("No se pudo parsear el precio base:", precioTexto);
      return;
    }

    console.log("Precio base parseado:", precioBase);
    
    // Capturar precio anterior ANTES de actualizar
    capturarPrecioAnterior();
    
    const cantidad = parseInt(elements.quantityInput?.value, 10) || 1;

    // Preparar los cambios
    const precioUnitario = precioBase.toFixed(2).replace(".", ",");
    const precioTotal = (precioBase * cantidad).toFixed(2).replace(".", ",");

    // Actualizar referencias de precios válidos
    lastValidPrices.unit = precioUnitario;
    lastValidPrices.total = precioTotal;

    // Marcar que estamos actualizando para evitar conflicts
    ourUpdate = true;
    try {
      // Actualizar precio unitario
      if (elements.unitPriceWrapper) {
        const newAmount = elements.unitPriceWrapper.querySelector(".amount");
        if (newAmount) {
          // Mostrar precio anterior solo si es diferente al actual
          if (previousUnitPrice !== null && previousUnitPrice !== precioBase) {
            const previousPrice = crearElementoPrecioAnterior(elements.unitPriceWrapper, "previous-price", newAmount);
            previousPrice.textContent = previousUnitPrice.toFixed(2).replace(".", ",") + " €";
            console.log("Mostrando precio anterior:", previousUnitPrice.toFixed(2).replace(".", ","));
          }
          newAmount.textContent = precioUnitario;
        }

        // Discount badge
        if (previousUnitPrice !== null && previousUnitPrice !== precioBase) {
          const currencySpan = elements.unitPriceWrapper.querySelector(".currency");
          if (currencySpan) {
            const descuento = ((previousUnitPrice - precioBase) / previousUnitPrice) * 100;
            const descuentoRedondeado = Math.round(descuento);
            let discountBadge = elements.unitPriceWrapper.querySelector(".discount-badge");
            if (descuentoRedondeado > 0) {
              if (!discountBadge) {
                discountBadge = document.createElement("span");
                discountBadge.className = "discount-badge";
                currencySpan.insertAdjacentElement("afterend", discountBadge);
              }
              discountBadge.textContent = "-" + descuentoRedondeado + "%";
            } else if (discountBadge) {
              discountBadge.remove();
            }
          }
        }
      }

      // Actualizar precio total
      if (elements.totalPriceWrapper) {
        const newTotalAmount = elements.totalPriceWrapper.querySelector(".amount");
        if (newTotalAmount) {
          // Mostrar precio total anterior
          if (previousUnitPrice !== null && previousUnitPrice !== precioBase) {
            const previousTotalPrice = crearElementoPrecioAnterior(elements.totalPriceWrapper, "previous-total-price", newTotalAmount);
            previousTotalPrice.textContent = (previousUnitPrice * cantidad).toFixed(2).replace(".", ",") + " €";
          }
          newTotalAmount.textContent = precioTotal;
        }
      }

      console.log("Precios actualizados - Unitario:", precioUnitario, "Total:", precioTotal);
    } finally {
      // Pequeño delay antes de permitir nuevas actualizaciones
      setTimeout(() => {
        ourUpdate = false;
      }, 100);
    }
  }

  // Event listeners con prevención de propagación
  function setupEventListeners() {
    const elements = getElements();
    if (elements.quantityInput && !elements.quantityInput.dataset.listenerAdded) {
      let quantityTimeout = null;
      
      const handler = (e) => {
        e.stopPropagation();
        console.log("Cambio en cantidad detectado");
        
        if (quantityTimeout) clearTimeout(quantityTimeout);
        quantityTimeout = setTimeout(() => {
          actualizarPrecios();
        }, 100);
      };

      ["input", "change"].forEach(event => {
        elements.quantityInput.addEventListener(event, handler, true);
      });
      
      elements.quantityInput.dataset.listenerAdded = "true";
      console.log("Event listeners configurados");
    }
  }

  // Observer para el precio base (SIN protector)
  function iniciarObserver() {
    const elements = getElements();
    if (!elements.priceUpdateSection) {
      console.log("Esperando priceUpdateSection...");
      setTimeout(iniciarObserver, 200);
      return;
    }

    console.log("Iniciando observer principal");
    
    const observer = new MutationObserver((mutations) => {
      if (!observerActive || ourUpdate) return;
      
      let shouldUpdate = false;
      mutations.forEach(mutation => {
        if (mutation.type === "childList" || mutation.type === "characterData") {
          const target = mutation.target;
          if (target.tagName === "BDI" || target.closest("bdi") || target.querySelector("bdi")) {
            shouldUpdate = true;
            console.log("Cambio detectado en precio dinámico");
          }
        }
      });

      if (shouldUpdate) {
        actualizarPrecios();
      }
    });

    observer.observe(elements.priceUpdateSection, {
      childList: true,
      subtree: true,
      characterData: true
    });

    console.log("Observer iniciado correctamente");
  }

  // Inicialización
  console.log("Iniciando configuración...");
  
  // Ocultar elementos inmediatamente
  ocultarElementos();
  
  // Configurar todo con un pequeño delay para asegurar que el DOM esté listo
  setTimeout(() => {
    actualizarPrecios();
    setupEventListeners();
    iniciarObserver();
  }, 100);
});
*/

// NUEVA VERSIÓN: solo mostrar precio con descuento como principal (unidad y total)
document.addEventListener("DOMContentLoaded", function () {
  console.log("DOM cargado (NUEVA VERSION DESCUENTOS)");

  const categoriasPermitidas = [1810, 1901];
  if (typeof wcdpc_ajax === "undefined" || !wcdpc_ajax.product_categories) return;

  const categoriasProducto = wcdpc_ajax.product_categories;
  const perteneceCategoria = categoriasProducto.some(cat => categoriasPermitidas.includes(cat));
  if (!perteneceCategoria) return;

  let updateTimeout = null;
  let ourUpdate = false;

  function getElements() {
    return {
      unitPriceWrapper: document.querySelector(".box-pricing .unit-price .price-wrapper"),
      totalPriceWrapper: document.querySelector(".box-pricing .total-price .price-wrapper"),
      quantityInput: document.querySelector(".quantity input.qty"),
      priceUpdateSection: document.querySelector(".rightpress_product_price_live_update")
    };
  }

  // Ocultar el bloque de precio dinámico original
  function ocultarElementos() {
    const elementos = document.querySelectorAll(".rightpress_product_price_live_update, .rightpress_clear_both");
    elementos.forEach(el => {
      el.style.display = "none";
    });
  }

  function actualizarPrecios() {
    if (updateTimeout) clearTimeout(updateTimeout);
    updateTimeout = setTimeout(realizarActualizacionPrecios, 50);
  }

  function limpiarDecoraciones(wrapper) {
    if (!wrapper) return;
    // Quitar precios anteriores, badges, textos informativos y <del>
    wrapper.querySelectorAll(".previous-price, .previous-total-price, .discount-badge, .informative-discount").forEach(el => el.remove());
    wrapper.querySelectorAll("del").forEach(el => el.remove());
  }

  function realizarActualizacionPrecios() {
    const elements = getElements();
    if (!elements.priceUpdateSection) return;

    const bdi = elements.priceUpdateSection.querySelector("bdi");
    if (!bdi) return;

    const precioTexto = bdi.textContent.trim();
    const precioSinMoneda = precioTexto.split(" ")[0];
    const precioFormateado = precioSinMoneda.replace(/\./g, '').replace(',', '.');
    const precioBase = parseFloat(precioFormateado);
    if (!precioBase || isNaN(precioBase)) return;

    const cantidad = parseInt(elements.quantityInput?.value, 10) || 1;
    const precioUnitario = precioBase.toFixed(2).replace(".", ",");
    const precioTotal = (precioBase * cantidad).toFixed(2).replace(".", ",");

    ourUpdate = true;
    try {
      // Precio unidad: solo el precio con descuento
      if (elements.unitPriceWrapper) {
        limpiarDecoraciones(elements.unitPriceWrapper);
        const amount = elements.unitPriceWrapper.querySelector(".amount");
        if (amount) {
          amount.textContent = precioUnitario;
        }
      }

      // Precio total: solo el total con descuento
      if (elements.totalPriceWrapper) {
        limpiarDecoraciones(elements.totalPriceWrapper);
        const amountTotal = elements.totalPriceWrapper.querySelector(".amount");
        if (amountTotal) {
          amountTotal.textContent = precioTotal;
        }
      }
    } finally {
      setTimeout(() => { ourUpdate = false; }, 100);
    }
  }

  function setupEventListeners() {
    const elements = getElements();
    if (elements.quantityInput && !elements.quantityInput.dataset.listenerAdded) {
      let quantityTimeout = null;
      const handler = (e) => {
        e.stopPropagation();
        if (quantityTimeout) clearTimeout(quantityTimeout);
        quantityTimeout = setTimeout(actualizarPrecios, 100);
      };

      ["input", "change"].forEach(event => {
        elements.quantityInput.addEventListener(event, handler, true);
      });
      elements.quantityInput.dataset.listenerAdded = "true";
    }
  }

  function iniciarObserver() {
    const elements = getElements();
    if (!elements.priceUpdateSection) {
      setTimeout(iniciarObserver, 200);
      return;
    }

    const observer = new MutationObserver((mutations) => {
      if (ourUpdate) return;
      let shouldUpdate = false;
      mutations.forEach(mutation => {
        if (mutation.type === "childList" || mutation.type === "characterData") {
          const target = mutation.target;
          if (target.tagName === "BDI" || target.closest("bdi") || target.querySelector("bdi")) {
            shouldUpdate = true;
          }
        }
      });
      if (shouldUpdate) actualizarPrecios();
    });

    observer.observe(elements.priceUpdateSection, {
      childList: true,
      subtree: true,
      characterData: true
    });
  }

  // Inicialización
  ocultarElementos();
  setTimeout(() => {
    actualizarPrecios();
    setupEventListeners();
    iniciarObserver();
  }, 100);
});



//MODIFICAR TEXTO DE TABLAS DESCUENTO POR CANTIDADES
document.addEventListener("DOMContentLoaded", function () {
    // Verificar si el body tiene la clase 'product-template-default'
    if (!document.body.classList.contains("product-template-default")) {
        return; // No hacer nada si no estamos en la página de producto
    }

    // Función para modificar los títulos de las columnas
    function modificarTitulos() {
        const pricingTable = document.querySelector(".rp_wcdpd_pricing_table");
        if (pricingTable) {
            const firstRow = pricingTable.querySelector("table tbody tr");
            if (firstRow) {
                const titleSpans = firstRow.querySelectorAll("td .rp_wcdpd_pricing_table_quantity");

                titleSpans.forEach((span) => {
                    let text = span.textContent.trim(); // Obtener el texto limpio

                    // Verifica si el texto es un rango (ejemplo: "46-91")
                    if (text.includes("-")) {
                        let firstNumber = text.split("-")[0]; // Extraer el primer número
                        span.textContent = `${firstNumber} unidades`;
                    } 
                    // Verifica si el texto tiene "+"
                    else if (text.endsWith("+")) {
                        let firstNumber = text.replace("+", "").trim(); // Quitar el "+"
                        span.textContent = `${firstNumber} unidades o más`;
                    }
                });
            }
        }
    }

    // Función para observar solo el contenedor de variaciones del producto
    function observarTabla() {
        const targetNode = document.querySelector(".elementor-add-to-cart.elementor-product-variable");

        if (!targetNode) {
            return; // No hacer nada si no encontramos el contenedor
        }

        const observer = new MutationObserver(() => {
            modificarTitulos();
        });

        const config = { childList: true, subtree: true }; // Detecta cambios dentro del contenedor

        observer.observe(targetNode, config);

        // Verificamos si la tabla ya está presente al iniciar
        modificarTitulos();
    }

    // Iniciar la observación
    observarTabla();
});

//SCRIPT PARA ACTUALIZAR EL SKU DEL PRODUCTO AUTOMÁTICAMENTE
jQuery(function ($) {
    const $form   = $('form.variations_form');
    const $skuBox = $('#sku-dinamico');
    if (!$form.length || !$skuBox.length) return;

    const skuDefault = $skuBox.text().trim();

    $form.on('found_variation', (e, v) =>
        $skuBox.text(v.sku && v.sku.length ? v.sku : skuDefault)
    );
    $form.on('reset_data hide_variation', () =>
        $skuBox.text(skuDefault)
    );
});