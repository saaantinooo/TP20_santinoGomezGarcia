<?php
// Conexión a la BD
$conexion = mysqli_connect("localhost", "root", "", "inmobiliaria")
    or die("Problemas con la conexión: " . mysqli_connect_error());

// Consulta (Corregida: se agregó *)
$registros = mysqli_query($conexion, "SELECT * FROM viviendas")
    or die("Problemas en la consulta: " . mysqli_error($conexion));

// Mostrar resultados (Corregido: 'echo' dentro del bucle)
while ($reg = mysqli_fetch_array($registros)) {
    echo "ID: " . $reg['id'] . "<br>";
    echo "Tipo: " . $reg['tipo'] . "<br>";
    echo "Zona: " . $reg['zona'] . "<br>";
    echo "Dirección: " . $reg['direccion'] . "<br>";
    echo "Dormitorios: " . $reg['dormitorios'] . "<br>"; // Corregida concatenación
    echo "Precio: $" . $reg['precio'] . "<br>";
    echo "Tamaño: " . $reg['tamano'] . " m²<br>";
    echo "Extras: " . $reg['extras'] . "<br><hr>";
}

mysqli_close($conexion);
?>


