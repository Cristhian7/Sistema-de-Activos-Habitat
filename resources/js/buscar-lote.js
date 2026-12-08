document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('searchInput');
    if (!input) return;

    const filas = Array.from(document.querySelectorAll('tr.fila-lote'));
    const filaSinResultados = document.getElementById('filaSinResultados');
    const contador = document.getElementById('contadorResultados');

    // Minúsculas y sin tildes, para que "tecnologia" encuentre "Tecnología"
    function normalizar(texto) {
        return (texto || '')
            .toString()
            .toLowerCase()
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '');
    }

    function filtrar() {
        const q = normalizar(input.value.trim());
        let visibles = 0;

        filas.forEach(function (fila) {
            // Coincide si el texto aparece en lote, fecha, modelo, proveedor, factura o algún código
            const coincide = q === '' ||
                ['lote', 'fecha', 'modelo', 'proveedor', 'factura', 'codigos'].some(function (campo) {
                    return normalizar(fila.dataset[campo]).includes(q);
                });

            fila.style.display = coincide ? '' : 'none';
            if (coincide) visibles++;
        });

        // Mensaje de "sin resultados" solo si hay texto y nada coincide
        if (filaSinResultados) {
            filaSinResultados.style.display = (q !== '' && visibles === 0) ? '' : 'none';
        }

        if (contador) {
            contador.textContent = q === '' ? '' : visibles + ' de ' + filas.length + ' lotes';
        }
    }

    // Filtra en vivo mientras se escribe
    input.addEventListener('input', filtrar);

    // Evita que Enter envíe el formulario
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') e.preventDefault();
    });

    filtrar();
});
