<?php

$host = "localhost";
$database = "store";
$username = "root";
$password = "";

try {
    $conn = new mysqli($host, $username, $password);
    if ($conn->connect_error) {
        throw new Exception("Ошибка подключения к серверу БД: " . $conn->connect_error);
    }
    
    // Выбираем базу данных
    $conn->select_db($database);
} catch (Exception $e) {
    die("Ошибка подключения к БД: " . $e->getMessage());
}

?>