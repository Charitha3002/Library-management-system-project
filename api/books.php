<?php
// books.php - API for managing books
session_start();
require_once 'db.php';

$action = isset($_GET['action']) ? $_GET['action'] : '';
$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

if ($action === 'list') {
    // List all books
    $stmt = $conn->query("SELECT * FROM books ORDER BY title ASC");
    $books = $stmt->fetchAll(PDO::FETCH_ASSOC);
    sendJsonResponse("success", "Books retrieved", $books);

} elseif ($action === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Add Book (Admin Only)
    if (!$isAdmin) sendJsonResponse("error", "Unauthorized");

    $isbn = $_POST['isbn'] ?? '';
    $title = $_POST['title'] ?? '';
    $author = $_POST['author'] ?? '';
    $category = $_POST['category'] ?? '';
    $copies = isset($_POST['copies']) ? (int)$_POST['copies'] : 1;

    try {
        $stmt = $conn->prepare("INSERT INTO books (isbn, title, author, category, total_copies, available_copies) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$isbn, $title, $author, $category, $copies, $copies]);
        sendJsonResponse("success", "Book added successfully");
    } catch(PDOException $e) {
        sendJsonResponse("error", "Error adding book: " . $e->getMessage());
    }

} elseif ($action === 'delete' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Delete Book (Admin Only)
    if (!$isAdmin) sendJsonResponse("error", "Unauthorized");

    $id = $_POST['id'] ?? 0;
    try {
        $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
        $stmt->execute([$id]);
        sendJsonResponse("success", "Book deleted successfully");
    } catch(PDOException $e) {
        sendJsonResponse("error", "Cannot delete: Books currently issued.");
    }

} else {
    sendJsonResponse("error", "Invalid or missing action in books.php");
}
?>
