<?php

$servername = "localhost";  
$username = "root";         
$password = "";            
$dbname = "dion_store";     


$conn = new mysqli($servername, $username, $password, $dbname);


if ($conn->connect_error) {
    error_log("Falha na conexão: " . $conn->connect_error);
    $conn = null;
}

if ($conn) {
    $conn->set_charset("utf8mb4");
}


date_default_timezone_set('America/Sao_Paulo');
?>
