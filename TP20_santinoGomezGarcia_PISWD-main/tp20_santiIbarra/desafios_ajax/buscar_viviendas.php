<?php
// --- 0. DEVOLVER JSON ---
// Es crucial indicar que la respuesta es JSON
header('Content-Type: application/json');

// --- 1. CONEXIÓN Y CONFIGURACIÓN ---
$conexion = mysqli_connect("localhost", "root", "", "inmobiliaria");

if (!$conexion) {
    // Enviar error como JSON
    echo json_encode([
        'error' => 'Problemas con la conexión: ' . mysqli_connect_error()
    ]);
    exit;
}

mysqli_set_charset($conexion, 'utf8');

// --- 2. OBTENER PARÁMETROS DE FILTRO Y PAGINACIÓN ---
$zona = isset($_GET['zona']) ? $_GET['zona'] : '';
$dormitorios = isset($_GET['dormitorios']) ? (int)$_GET['dormitorios'] : 0;
$precio_max = isset($_GET['precio_max']) ? (float)$_GET['precio_max'] : 0;
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$registrosPorPagina = 5;
$comienzo = ($pagina - 1) * $registrosPorPagina;

// --- 3. CONSTRUCCIÓN SEGURA DE CONSULTA ---
$sql_base = "FROM viviendas WHERE 1=1";
$tipos_parametros = ''; 
$valores_parametros = []; 

if (!empty($zona)) {
    $sql_base .= " AND zona = ?";
    $tipos_parametros .= 's';
    $valores_parametros[] = &$zona;
}
if ($dormitorios > 0) {
    $sql_base .= " AND dormitorios >= ?";
    $tipos_parametros .= 'i';
    $valores_parametros[] = &$dormitorios;
}
if ($precio_max > 0) {
    $sql_base .= " AND precio <= ?";
    $tipos_parametros .= 'd';
    $valores_parametros[] = &$precio_max;
}

// --- 4. CONSULTA PARA CONTAR TOTAL ---
$sql_count = "SELECT COUNT(*) as total " . $sql_base;
$stmt_count = mysqli_prepare($conexion, $sql_count);
if (count($valores_parametros) > 0) {
    mysqli_stmt_bind_param($stmt_count, $tipos_parametros, ...$valores_parametros);
}
mysqli_stmt_execute($stmt_count);
$resultado_count = mysqli_stmt_get_result($stmt_count);
$totalRegistros = mysqli_fetch_assoc($resultado_count)['total'];
$totalPaginas = ceil($totalRegistros / $registrosPorPagina);
mysqli_stmt_close($stmt_count);


// --- 5. CONSULTA PARA OBTENER DATOS PAGINADOS ---
$sql_data = "SELECT * " . $sql_base . " ORDER BY id DESC LIMIT ?, ?";
$tipos_parametros_data = $tipos_parametros . 'ii';
$valores_parametros_data = $valores_parametros;
$valores_parametros_data[] = &$comienzo;
$valores_parametros_data[] = &$registrosPorPagina;

$stmt_data = mysqli_prepare($conexion, $sql_data);
if (count($valores_parametros_data) > 0) {
    mysqli_stmt_bind_param($stmt_data, $tipos_parametros_data, ...$valores_parametros_data);
}
mysqli_stmt_execute($stmt_data);
$registros = mysqli_stmt_get_result($stmt_data);

$viviendas = [];
while ($reg = mysqli_fetch_assoc($registros)) {
    // Convertir números a tipos correctos (JSON los tratará bien)
    $reg['id'] = (int)$reg['id'];
    $reg['dormitorios'] = (int)$reg['dormitorios'];
    $reg['precio'] = (float)$reg['precio'];
    $reg['tamano'] = (int)$reg['tamano'];
    $viviendas[] = $reg;
}
mysqli_stmt_close($stmt_data);
mysqli_close($conexion);

// --- 6. CONSTRUIR Y DEVOLVER LA RESPUESTA JSON ---
$respuesta = [
    'paginacion' => [
        'paginaActual' => $pagina,
        'totalPaginas' => $totalPaginas,
        'totalRegistros' => $totalRegistros
    ],
    'viviendas' => $viviendas
];

echo json_encode($respuesta);

?>