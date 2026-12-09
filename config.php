<?php
/*
 * config.php - database connection for the Health Administration System
 *
 * Every page (login, register, admin, doctor, patient) loads this file with
 *     require_once __DIR__ . '/config.php';
 * and then uses the shared $conn (mysqli) object.
 *
 * Default XAMPP settings: host = localhost, user = root, password = (empty).
 * If you set a MySQL root password in XAMPP, put it in DB_PASS below.
 */

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'health_admin');
define('DB_PORT', 3306);          // change to 3307 if XAMPP MySQL runs on that port

// Do not throw exceptions: the pages check results themselves.
mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if ($conn->connect_errno) {
    http_response_code(500);
    $hint = ($conn->connect_errno == 1049)
        ? "Database '" . DB_NAME . "' does not exist. Import database.sql in phpMyAdmin first."
        : "Make sure Apache and MySQL are running in the XAMPP Control Panel and check config.php.";
    die("<h3>Database connection failed</h3><p>" . htmlspecialchars($conn->connect_error)
        . "</p><p>" . htmlspecialchars($hint) . "</p>");
}

$conn->set_charset('utf8mb4');
