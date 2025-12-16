<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Listado de Viviendas</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background-color: #f4f4f4; }
        .container { max-width: 900px; margin: auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1, h2 { color: #333; }
        .filters { background: #eee; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .filters form { display: flex; gap: 15px; align-items: center; flex-wrap: wrap; }
        .filters label { font-weight: bold; }
        .filters select, .filters input[type="number"], .filters input[type="submit"] { padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .filters input[type="submit"] { background-color: #007bff; color: white; cursor: pointer; }
        .listing { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .listing th, .listing td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        .listing th { background-color: #f2f2f2; }
        .listing tr:nth-child(even) { background-color: #f9f9f9; }
        .pagination { text-align: center; margin-top: 20px; }
        .pagination a { color: #007bff; padding: 8px 12px; text-decoration: none; border: 1px solid #ddd; margin: 0 3px; border-radius: 4px; }
        .pagination a:hover { background-color: #f0f0f0; }
        .pagination span { padding: 8px 12px; color: #777; border: 1px solid #ddd; border-radius: 4px; background-color: #f5f5f5; }
    </style>
</head>
<body>

<div class="container">
    <h1>Listado de Viviendas 🏡</h1>

    <?php
    // --- 1. CONEXIÓN Y CONFIGURACIÓN ---
    $conexion = mysqli_connect("localhost", "root", "", "inmobiliaria")
        or die("Problemas con la conexión: " . mysqli_connect_error());

    // --- 2. OBTENER PARÁMETROS DE FILTRO Y PAGINACIÓN ---
    
    // Filtros (con valores por defecto)
    $zona = isset($_GET['zona']) ? $_GET['zona'] : '';
    $dormitorios = isset($_GET['dormitorios']) ? (int)$_GET['dormitorios'] : 0;
    $precio_max = isset($_GET['precio_max']) ? (float)$_GET['precio_max'] : 0;
    
    // Paginación
    $pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
    $registrosPorPagina = 5;
    $comienzo = ($pagina - 1) * $registrosPorPagina;

    // --- 3. CONSTRUCCIÓN SEGURA DE CONSULTA (PREPARED STATEMENTS) ---
    $sql_base = "FROM viviendas WHERE 1=1";
    $tipos_parametros = ''; // String para mysqli_bind_param (e.g., 'sid')
    $valores_parametros = []; // Array para mysqli_bind_param

    if (!empty($zona)) {
        $sql_base .= " AND zona = ?";
        $tipos_parametros .= 's'; // 's' para string
        $valores_parametros[] = $zona;
    }
    if ($dormitorios > 0) {
        $sql_base .= " AND dormitorios >= ?";
        $tipos_parametros .= 'i'; // 'i' para integer
        $valores_parametros[] = $dormitorios;
    }
    if ($precio_max > 0) {
        $sql_base .= " AND precio <= ?";
        $tipos_parametros .= 'd'; // 'd' para double/float
        $valores_parametros[] = $precio_max;
    }

    // --- 4. CONSULTA PARA CONTAR TOTAL DE REGISTROS (para paginación) ---
    $sql_count = "SELECT COUNT(*) as total " . $sql_base;
    $stmt_count = mysqli_prepare($conexion, $sql_count);

    if (count($valores_parametros) > 0) {
        $bind_names[] = $tipos_parametros;
        for ($i=0; $i<count($valores_parametros); $i++) {
            $bind_name = 'bind' . $i;
            $$bind_name = $valores_parametros[$i];
            $bind_names[] = &$$bind_name;
        }
        call_user_func_array(array($stmt_count, 'bind_param'), $bind_names);
    }
    
    mysqli_stmt_execute($stmt_count);
    $resultado_count = mysqli_stmt_get_result($stmt_count);
    $totalRegistros = mysqli_fetch_assoc($resultado_count)['total'];
    $totalPaginas = ceil($totalRegistros / $registrosPorPagina);
    mysqli_stmt_close($stmt_count);

    
    // --- 5. CONSULTA PARA OBTENER REGISTROS DE LA PÁGINA ACTUAL ---
    $sql_data = "SELECT * " . $sql_base . " LIMIT ?, ?";
    $tipos_parametros .= 'ii'; // 'i' para $comienzo, 'i' para $registrosPorPagina
    $valores_parametros[] = $comienzo;
    $valores_parametros[] = $registrosPorPagina;

    $stmt_data = mysqli_prepare($conexion, $sql_data);
    if (count($valores_parametros) > 0) {
        $bind_names = [];
        $bind_names[] = $tipos_parametros;
        for ($i=0; $i<count($valores_parametros); $i++) {
            $bind_name = 'bind' . $i;
            $$bind_name = $valores_parametros[$i];
            $bind_names[] = &$$bind_name;
        }
        call_user_func_array(array($stmt_data, 'bind_param'), $bind_names);
    }
    mysqli_stmt_execute($stmt_data);
    $registros = mysqli_stmt_get_result($stmt_data);
    ?>

    <div class="filters">
        <h2>Filtrar Propiedades</h2>
        <form method="GET" action="">
            <label for="zona">Zona:</label>
            <select name="zona" id="zona">
                <option value="">Todas</option>
                <option value="Norte" <?php echo ($zona == 'Norte') ? 'selected' : ''; ?>>Norte</option>
                <option value="Sur" <?php echo ($zona == 'Sur') ? 'selected' : ''; ?>>Sur</option>
                <option value="Este" <?php echo ($zona == 'Este') ? 'selected' : ''; ?>>Este</option>
                <option value="Oeste" <?php echo ($zona == 'Oeste') ? 'selected' : ''; ?>>Oeste</option>
                <option value="Centro" <?php echo ($zona == 'Centro') ? 'selected' : ''; ?>>Centro</option>
            </select>

            <label for="dormitorios">Dormitorios (mín):</label>
            <input type="number" name="dormitorios" id="dormitorios" value="<?php echo $dormitorios; ?>" min="0" style="width: 60px;">

            <label for="precio_max">Precio (máx):</label>
            <input type="number" name="precio_max" id="precio_max" value="<?php echo $precio_max; ?>" min="0" step="10000">

            <input type="submit" value="Filtrar">
        </form>
    </div>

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
        <tbody>
            <?php
            if (mysqli_num_rows($registros) > 0) {
                while ($reg = mysqli_fetch_assoc($registros)) {
                    echo "<tr>";
                    echo "<td>" . htmlspecialchars($reg['tipo']) . "</td>";
                    echo "<td>" . htmlspecialchars($reg['zona']) . "</td>";
                    echo "<td>" . htmlspecialchars($reg['direccion']) . "</td>";
                    echo "<td>" . $reg['dormitorios'] . "</td>";
                    echo "<td>$" . number_format($reg['precio'], 2) . "</td>";
                    echo "<td>" . $reg['tamano'] . " m²</td>";
                    echo "<td>" . htmlspecialchars($reg['extras']) . "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='7'>No se encontraron viviendas con esos criterios.</td></tr>";
            }
            mysqli_stmt_close($stmt_data);
            mysqli_close($conexion);
            ?>
        </tbody>
    </table>

    <div class="pagination">
        <?php
        // Parámetros de filtro actuales para pasarlos a los links de paginación
        $parametros_query = $_GET;
        
        // Botón "Anterior"
        if ($pagina > 1) {
            $parametros_query['pagina'] = $pagina - 1;
            echo "<a href='?" . http_build_query($parametros_query) . "'>&laquo; Anterior</a>";
        } else {
            echo "<span>&laquo; Anterior</span>";
        }

        // Números de página (opcional, pero útil)
        $inicio = max(1, $pagina - 2);
        $fin = min($totalPaginas, $pagina + 2);
        
        if ($inicio > 1) {
            $parametros_query['pagina'] = 1;
            echo "<a href='?" . http_build_query($parametros_query) . "'>1</a>";
            if ($inicio > 2) echo "<span>...</span>";
        }
        
        for ($i = $inicio; $i <= $fin; $i++) {
            $parametros_query['pagina'] = $i;
            if ($i == $pagina) {
                echo "<span>$i</span>";
            } else {
                echo "<a href='?" . http_build_query($parametros_query) . "'>$i</a>";
            }
        }
        
        if ($fin < $totalPaginas) {
            if ($fin < $totalPaginas - 1) echo "<span>...</span>";
            $parametros_query['pagina'] = $totalPaginas;
            echo "<a href='?" . http_build_query($parametros_query) . "'>$totalPaginas</a>";
        }

        // Botón "Siguiente"
        if ($pagina < $totalPaginas) {
            $parametros_query['pagina'] = $pagina + 1;
            echo "<a href='?" . http_build_query($parametros_query) . "'>Siguiente &raquo;</a>";
        } else {
            echo "<span>Siguiente &raquo;</span>";
        }
        ?>
    </div>

</div>
</body>
</html>
