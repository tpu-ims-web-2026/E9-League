<?php
// config.php: the ONLY file that knows where the database is
date_default_timezone_set('Europe/Istanbul');

$server_name = $_SERVER['SERVER_NAME'] ?? 'localhost';
$local = in_array($server_name, ['localhost', '127.0.0.1', ''], true);

$host = $local ? 'localhost'      : 'sqlXXX.infinityfree.com'; // MySQL host name
$name = $local ? 'league_project' : 'if0_XXXXXXXX_league';     // database name
$user = $local ? 'root'           : 'if0_XXXXXXXX';            // MySQL username
$pass = $local ? ''               : '***';                     // Keep *** in GitHub/ALMS zip; put real password only on the live host

try {
    $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $e) {
    die("Database connection failed.");
}
