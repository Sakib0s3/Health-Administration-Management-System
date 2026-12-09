<?php
session_start();
require_once __DIR__ . '/config.php';

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: index.html");
    exit();
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$role     = $_POST['role'] ?? '';

$stmt = $conn->prepare("SELECT id, password FROM users WHERE username = ? AND role = ?");
$stmt->bind_param("ss", $username, $role);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['role'] = $role;
    if ($role == 'admin') {
        header("Location: admin.php");
    } elseif ($role == 'doctor') {
        header("Location: doctor.php");
    } else {
        header("Location: patient.php");
    }
    exit();
}

// Wrong username, role or password: go back to the login form with a message
$conn->close();
header("Location: index.html?error=1");
exit();
