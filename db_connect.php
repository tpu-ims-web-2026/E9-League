<?php
// Database configuration variables
$host = 'localhost'; // XAMPP runs locally
$dbname = 'league_project'; // The database we created in phpMyAdmin
$username = 'root'; // The default XAMPP MySQL username
$password = ''; // The default XAMPP password is empty

// Attempt to connect using PDO (PHP Data Objects)
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    
    // Set PDO error mode to exception so we can see errors clearly for debugging
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Uncomment the line below just to test the connection, then delete it later
    //echo "Connected successfully!"; 
} catch(PDOException $e) {
    // If the connection fails, stop the site and print the error
    die("Connection failed: " . $e->getMessage());
}
?>