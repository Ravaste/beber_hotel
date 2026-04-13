<?php
$servername = "localhost";
$username = "hoteluser";     
$password = "azerty";        
$dbname = "beberhotelnouveau";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}
?>