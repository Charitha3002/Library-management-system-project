<?php
// db.php - Database connection setup
$host = 'localhost';
$db_name = 'library_management';
$username = 'root'; // Adjust to your WAMP/XAMPP defaults
$password = '';

try {
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $db_name, $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $exception) {
    // In production, log this instead of echoing
    echo "Connection error: " . $exception->getMessage();
    exit();
}

// Helper function to send JSON responses
function sendJsonResponse($status, $message, $data = null) {
    header("Content-Type: application/json");
    echo json_encode([
        "status" => $status,
        "message" => $message,
        "data" => $data
    ]);
    exit();
}
?>
