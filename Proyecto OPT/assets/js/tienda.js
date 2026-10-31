// Botones + y − del selector de cantidad.
// Cada tarjeta busca su propio input: cambiar una cantidad no debe afectar otro producto.
        document.querySelectorAll(".selector-cantidad").forEach(function (selector) {
            var campo = selector.querySelector("input");
            selector.addEventListener("click", function (evento) {
                // closest identifica el botón aunque el clic caiga sobre un elemento de su interior.
                var boton = evento.target.closest("button[data-paso]");
                if (!boton) { return; }
                var minimo = parseInt(campo.min, 10) || 1, maximo = parseInt(campo.max, 10) || 99;
                // data-paso indica si se suma o resta; min y max vienen de las cantidades permitidas.
                var valor = (parseInt(campo.value, 10) || minimo) + parseInt(boton.dataset.paso, 10);
                // PHP vuelve a comprobar stock y cantidad al agregar el producto al carrito.
                campo.value = Math.max(minimo, Math.min(maximo, valor));
            });
        });
