<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado AJAX de Viviendas</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f4; }
        .container { max-width: 900px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1, h2 { color: #333; }
        .filters { background: #eee; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .filters form { display: flex; gap: 15px; align-items: center; }
        .filters label { font-weight: bold; }
        .filters select, .filters input[type="number"] { padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .listing { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .listing th, .listing td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .listing th { background-color: #f2f2f2; }
        .listing tr:nth-child(even) { background-color: #f9f9f9; }
        .pagination { text-align: center; margin-top: 20px; }
        .pagination button { color: #007bff; padding: 8px 12px; text-decoration: none; border: 1px solid #ddd; margin: 0 3px; border-radius: 4px; background-color: white; cursor: pointer; }
        .pagination button:hover { background-color: #f0f0f0; }
        .pagination button:disabled { color: #777; border: 1px solid #ddd; background-color: #f5f5f5; cursor: default; }
        #loading { text-align: center; font-style: italic; display: none; }
    </style>
</head>
<body>

<div class="container">
    <h1>Listado de Viviendas (AJAX) ⚡</h1>
    
    <div class="filters">
        <h2>Filtrar Propiedades</h2>
        <form id="filtrosForm">
            <label for="zona">Zona:</label>
            <select name="zona" id="zona">
                <option value="">Todas</option>
                <option value="Norte">Norte</option>
                <option value="Sur">Sur</option>
                <option value="Oeste">Oeste</option>
                <option value="Centro">Centro</option>
            </select>

            <label for="dormitorios">Dormitorios (mín):</label>
            <input type="number" name="dormitorios" id="dormitorios" value="0" min="0" style="width: 60px;">

            <label for="precio_max">Precio (máx):</label>
            <input type="number" name="precio_max" id="precio_max" value="0" min="0" step="10000">
            
            </form>
    </div>

    <div id="loading">Cargando...</div>

    <table class="listing">
        <thead>
            <tr>
                <th>Tipo</th>
                <th>Zona</th>
                <th>Dirección</th>
                <th>Dorm.</th>
                <th>Precio</th>
                <th>Tamaño</th>
                <th>Extras</th>
            </tr>
        </thead>
        <tbody id="resultadosBody">
            </tbody>
    </table>

    <div class="pagination" id="paginationControls">
        <button id="btnAnterior" disabled>&laquo; Anterior</button>
        <span id="infoPagina">Página 1 de 1</span>
        <button id="btnSiguiente" disabled>&raquo; Siguiente</button>
    </div>
</div>

<script>
    // --- ESTADO DE LA APLICACIÓN ---
    let currentPage = 1;
    let totalPages = 1;

    // --- REFERENCIAS A ELEMENTOS DEL DOM ---
    const form = document.getElementById('filtrosForm');
    const resultsBody = document.getElementById('resultadosBody');
    const loading = document.getElementById('loading');
    
    const btnAnterior = document.getElementById('btnAnterior');
    const btnSiguiente = document.getElementById('btnSiguiente');
    const infoPagina = document.getElementById('infoPagina');

    // --- FUNCIÓN PRINCIPAL PARA BUSCAR DATOS ---
    async function buscarViviendas(pagina = 1) {
        loading.style.display = 'block';
        resultsBody.innerHTML = ''; // Limpiar resultados anteriores
        currentPage = pagina;

        // 1. Construir la URL con parámetros
        const formData = new FormData(form);
        const params = new URLSearchParams(formData);
        params.append('pagina', currentPage);
        
        const url = `buscar_viviendas.php?${params.toString()}`;

        try {
            // 2. Ejecutar el fetch
            const response = await fetch(url);
            if (!response.ok) {
                throw new Error(`Error HTTP: ${response.status}`);
            }
            const data = await response.json();

            // 3. Renderizar resultados
            renderResultados(data.viviendas);
            
            // 4. Actualizar paginación
            totalPages = data.paginacion.totalPaginas;
            renderPaginacion(data.paginacion);

        } catch (error) {
            console.error('Error al buscar viviendas:', error);
            resultsBody.innerHTML = `<tr><td colspan='7'>Error al cargar los datos.</td></tr>`;
        } finally {
            loading.style.display = 'none';
        }
    }

    // --- FUNCIONES AUXILIARES DE RENDERIZADO ---
    function renderResultados(viviendas) {
        if (viviendas.length === 0) {
            resultsBody.innerHTML = `<tr><td colspan='7'>No se encontraron viviendas con esos criterios.</td></tr>`;
            return;
        }

        let html = '';
        viviendas.forEach(reg => {
            html += `
                <tr>
                    <td>${reg.tipo}</td>
                    <td>${reg.zona}</td>
                    <td>${reg.direccion}</td>
                    <td>${reg.dormitorios}</td>
                    <td>$${new Intl.NumberFormat('es-AR').format(reg.precio)}</td>
                    <td>${reg.tamano} m²</td>
                    <td>${reg.extras}</td>
                </tr>
            `;
        });
        resultsBody.innerHTML = html;
    }

    function renderPaginacion(paginacion) {
        currentPage = paginacion.paginaActual;
        totalPages = paginacion.totalPaginas;
        
        infoPagina.textContent = `Página ${currentPage} de ${totalPages}`;
        
        btnAnterior.disabled = (currentPage <= 1);
        btnSiguiente.disabled = (currentPage >= totalPages);
    }

    // --- EVENT LISTENERS ---
    
    // Buscar cuando se cambia un filtro
    form.addEventListener('change', () => {
        buscarViviendas(1); // Ir a la página 1 al cambiar filtros
    });
    
    // Buscar al cargar la página por primera vez
    document.addEventListener('DOMContentLoaded', () => {
        buscarViviendas(1);
    });

    // Eventos de botones de paginación
    btnAnterior.addEventListener('click', () => {
        if (currentPage > 1) {
            buscarViviendas(currentPage - 1);
        }
    });

    btnSiguiente.addEventListener('click', () => {
        if (currentPage < totalPages) {
            buscarViviendas(currentPage + 1);
        }
    });

</script>
</body>
</html>