<?php
// auth.php - Authentication logic
session_start();
require_once 'db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'login') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    // Hardcoded MD5 for demo purposes. Use password_hash() in production.
    $hashed_password = md5($password); 

    $stmt = $conn->prepare("SELECT id, name, email, role FROM users WHERE email = ? AND password = ?");
    $stmt->execute([$email, $hashed_password]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        sendJsonResponse("success", "Login successful", $user);
    } else {
        sendJsonResponse("error", "Invalid credentials");
    }
} elseif ($action === 'logout') {
    session_destroy();
    sendJsonResponse("success", "Logged out successfully");
} elseif ($action === 'check') {
    // Check if user is logged in
    if(isset($_SESSION['user_id'])) {
        sendJsonResponse("success", "Authenticated", [
            "id" => $_SESSION['user_id'],
            "name" => $_SESSION['user_name'],
            "role" => $_SESSION['user_role']
        ]);
    } else {
        sendJsonResponse("error", "Not authenticated");
    }
} else {
    sendJsonResponse("error", "Invalid action");
}
?>
