<?php
session_start();

$host = "localhost:3307";
$username = "root";
$password = "";
$dbname = "fitness_tracker";

// Buat koneksi
$conn = new mysqli($host, $username, $password, $dbname);

// Cek koneksi
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");
