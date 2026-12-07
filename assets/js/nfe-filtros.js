(function () {
    'use strict';

    var form = document.getElementById('nfe-filtros');
    if (!form) { return; }

    function aplicar() {
        form.submit();
    }

    // Selects e datas aplicam ao trocar.
    ['status', 'de', 'ate'].forEach(function (nome) {
        var el = form.elements[nome];
        if (el) { el.addEventListener('change', aplicar); }
    });

    // Busca com debounce de 400ms.
    var q = form.elements.q;
    if (q) {
        var timer = null;
        var ultimo = q.value;
        q.addEventListener('input', function () {
            clearTimeout(timer);
            timer = setTimeout(function () {
                if (q.value !== ultimo) {
                    ultimo = q.value;
                    aplicar();
                }
            }, 400);
        });
        // Enter envia na hora (comportamento nativo); evita duplicar.
        form.addEventListener('submit', function () { clearTimeout(timer); });
    }
})();
