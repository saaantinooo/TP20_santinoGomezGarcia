<?php
$conexion = mysqli_connect("localhost", "root", "", "inmobiliaria")
    or die("Problemas con la conexión: " . mysqli_connect_error());

// Configuración de paginación
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$registrosPorPagina = 5; // Corregido nombre de variable
$comienzo = ($pagina - 1) * $registrosPorPagina; // Corregido: se agregó *

// Consulta con límite (Corregida: se agregó *)
$registros = mysqli_query($conexion, 
    "SELECT * FROM viviendas LIMIT $comienzo, $registrosPorPagina")
    or die("Problemas en la consulta: " . mysqli_error($conexion));

// Mostrar registros (Corregido: 'echo' dentro del bucle)
while ($reg = mysqli_fetch_array($registros)) {
    // Mejoré la legibilidad del 'echo'
    echo "ID: " . $reg['id'] . " - " . $reg['tipo'] . 
         " en " . $reg['zona'] . 
         " - Precio: $" . $reg['precio'] . "<br>";
}

// Botón siguiente página
// (Nota: Esto se mejora en la siguiente sección)
echo "<br><a href='listado.php?pagina=" . ($pagina + 1) . "'>Siguiente página</a>";

mysqli_close($conexion);
?>