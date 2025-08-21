<?php
$servername = "localhost";
$username = "root";
$password = "Randuna718#"; 
$database = "fitzone";

$conn = new mysqli($servername, $username, $password, $database);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>
