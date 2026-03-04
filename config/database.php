<?php
// Database Configuration
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'db_peminjaman_alat';

// Create connection
$conn = new mysqli($host, $username, $password, $database);

// Check connection
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Set charset to utf8mb4
$conn->set_charset("utf8mb4");

// Function to close connection
function closeConnection($conn) {
    if ($conn) {
        $conn->close();
    }
}

// Function to escape string
function escapeString($conn, $string) {
    return $conn->real_escape_string($string);
}

// Function to execute query
function executeQuery($conn, $sql) {
    $result = $conn->query($sql);
    if (!$result) {
        die("Query error: " . $conn->error);
    }
    return $result;
}

// Function to check if table exists
function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result->num_rows > 0;
}

// Function to get last insert ID
function getLastInsertId($conn) {
    return $conn->insert_id;
}

// Function to get affected rows
function getAffectedRows($conn) {
    return $conn->affected_rows;
}
?>
