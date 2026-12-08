document.addEventListener('DOMContentLoaded', function () {
    const inputL4 = document.getElementById('cod_l4');
    const infoEmpleado = document.getElementById('infoEmpleado');

    if (!inputL4) return;

    // Último código ya consultado: evita repetir la búsqueda (y el aviso) por el mismo valor,
    // por ejemplo cuando Enter y la pérdida de foco disparan la consulta casi al mismo tiempo.
    let ultimoCodigoBuscado = null;
    let temporizadorAviso = null;

    // Aviso en la página (no bloquea como un alert) que se quita solo
    const aviso = document.createElement('div');
    aviso.className = 'text-danger small mt-1';
    aviso.style.display = 'none';
    aviso.setAttribute('role', 'alert');
    inputL4.insertAdjacentElement('afterend', aviso);

    function mostrarAviso(texto) {
        aviso.textContent = texto;
        aviso.style.display = '';
        clearTimeout(temporizadorAviso);
        temporizadorAviso = setTimeout(quitarAviso, 6000);
    }

    function quitarAviso() {
        clearTimeout(temporizadorAviso);
        aviso.style.display = 'none';
        aviso.textContent = '';
    }

    function ocultarEmpleado() {
        if (infoEmpleado) infoEmpleado.style.display = 'none';
    }

    function buscarEmpleado() {
        const codL4 = inputL4.value.trim();

        if (!codL4) {
            ultimoCodigoBuscado = null;
            ocultarEmpleado();
            quitarAviso();
            return;
        }

        // Mismo código que la última vez: no se consulta ni se avisa otra vez
        if (codL4 === ultimoCodigoBuscado) return;
        ultimoCodigoBuscado = codL4;

        fetch(`/traslados/buscar-empleado?cod_l4=${encodeURIComponent(codL4)}`, {
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            // Si mientras tanto se escribió otro código, esta respuesta ya no aplica
            if (inputL4.value.trim() !== codL4) return;

            if (data.success) {
                quitarAviso();
                document.getElementById('lblNombreEmpleado').textContent = data.nombre_completo;
                document.getElementById('lblPuesto').textContent = data.puesto;
                document.getElementById('lblAfiliado').textContent = data.afiliado;
                if (infoEmpleado) infoEmpleado.style.display = 'block';
            } else {
                ocultarEmpleado();
                mostrarAviso('No se encontró ningún empleado con ese código L4.');
            }
        })
        .catch(error => {
            // Si falló la consulta, que se pueda volver a intentar con el mismo código
            ultimoCodigoBuscado = null;
            console.error('Error en la búsqueda de empleado:', error);
        });
    }

    // Al escribir, el aviso anterior ya no corresponde y se permite buscar de nuevo
    inputL4.addEventListener('input', function () {
        ultimoCodigoBuscado = null;
        quitarAviso();
    });

    // Búsqueda al perder el foco (blur)
    inputL4.addEventListener('blur', buscarEmpleado);

    // Búsqueda al presionar Enter (evita que se envíe el formulario)
    inputL4.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault(); // Detiene el envío del formulario
            buscarEmpleado();   // Ejecuta la búsqueda AJAX
        }
    });

    // Si el campo ya trae un valor al cargar (ej. en edición), busca automáticamente
    if (inputL4.value.trim() !== '') {
        buscarEmpleado();
    }
});
