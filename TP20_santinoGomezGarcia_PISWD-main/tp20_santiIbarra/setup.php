<?php
// Database configuration
$host = 'localhost';
$user = 'root';
$pass = '';

// Create connection
$conn = new mysqli($host, $user, $pass);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS inmobiliaria";
if ($conn->query($sql) === TRUE) {
    echo "Database created successfully\n";
} else {
    echo "Error creating database: " . $conn->error . "\n";
}

// Select the database
$conn->select_db("inmobiliaria");

// SQL to create table
$sql = "CREATE TABLE IF NOT EXISTS viviendas (
  id INT(3) AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(15),
  zona VARCHAR(15),
  direccion VARCHAR(30),
  dormitorios INT(1),
  precio FLOAT(10,2),
  tamano INT(5),
  extras SET('Piscina', 'Jardin', 'Garage')
)";

if ($conn->query($sql) === TRUE) {
    echo "Table viviendas created successfully\n";
} else {
    echo "Error creating table: " . $conn->error . "\n";
}

// Insert sample data
$sql = "INSERT IGNORE INTO viviendas (tipo, zona, direccion, dormitorios, precio, tamano, extras) VALUES
('Casa', 'Norte', 'Av. del Libertador 123', 3, 350000.00, 120, 'Piscina,Jardin'),
('Depto', 'Centro', 'Corrientes 456', 2, 180000.00, 70, 'Garage'),
('Casa', 'Sur', '9 de Julio 789', 4, 420000.00, 150, 'Jardin,Garage'),
('Depto', 'Norte', 'Maipu 321', 1, 120000.00, 45, ''),
('PH', 'Oeste', 'Rivadavia 1010', 2, 210000.00, 80, 'Jardin'),
('Casa', 'Norte', 'Sucre 555', 3, 380000.00, 130, 'Piscina,Garage'),
('Depto', 'Centro', 'Santa Fe 1234', 2, 200000.00, 75, 'Garage')";

if ($conn->multi_query($sql) === TRUE) {
    echo "Sample data inserted successfully\n";
} else {
    echo "Error inserting data: " . $conn->error . "\n";
}

$conn->close();
echo "Setup completed! You can now access the application at <a href='listado.php'>listado.php</a>";
?>
