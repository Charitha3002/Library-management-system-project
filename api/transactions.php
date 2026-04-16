<?php
// transactions.php - Circulation (Issue/Return) logic
session_start();
require_once 'db.php';

if (!isset($_SESSION['user_id'])) {
    sendJsonResponse("error", "User not logged in");
}

$action = isset($_GET['action']) ? $_GET['action'] : '';
$userId = $_SESSION['user_id'];
$isAdmin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';

if ($action === 'issue' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Issue a Book
    if (!$isAdmin) sendJsonResponse("error", "Only admins can issue books");
    
    $studentId = $_POST['user_id'] ?? 0;
    $bookId = $_POST['book_id'] ?? 0;
    $issueDate = date('Y-m-d');
    $dueDate = date('Y-m-d', strtotime('+14 days')); // standard 14 day checkout

    try {
        $conn->beginTransaction();

        // Check availability
        $stmt = $conn->prepare("SELECT available_copies FROM books WHERE id = ? AND available_copies > 0 FOR UPDATE");
        $stmt->execute([$bookId]);
        
        if ($stmt->rowCount() > 0) {
            // Check if already issued by user
             $checkCurrent = $conn->prepare("SELECT id FROM transactions WHERE user_id = ? AND book_id = ? AND status = 'issued'");
             $checkCurrent->execute([$studentId, $bookId]);
             
             if($checkCurrent->rowCount() > 0) {
                  $conn->rollBack();
                  sendJsonResponse("error", "User already has this book checked out.");
             }

            // Issue Book
            $issueStmt = $conn->prepare("INSERT INTO transactions (user_id, book_id, issue_date, due_date) VALUES (?, ?, ?, ?)");
            $issueStmt->execute([$studentId, $bookId, $issueDate, $dueDate]);

            // Decrement copies
            $updateBook = $conn->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE id = ?");
            $updateBook->execute([$bookId]);

            $conn->commit();
            sendJsonResponse("success", "Book issued successfully. Due: " . $dueDate);
        } else {
            $conn->rollBack();
            sendJsonResponse("error", "Book not available");
        }
    } catch(PDOException $e) {
        $conn->rollBack();
        sendJsonResponse("error", "Transaction failed: " . $e->getMessage());
    }

} elseif ($action === 'return' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    // Return a Book (Admin handles returns)
    if (!$isAdmin) sendJsonResponse("error", "Only admins can process returns.");

    $transactionId = $_POST['transaction_id'] ?? 0;
    $returnDate = date('Y-m-d');

    try {
        $conn->beginTransaction();

        // Get Transaction Details
        $stmt = $conn->prepare("SELECT book_id, due_date FROM transactions WHERE id = ? AND status = 'issued' FOR UPDATE");
        $stmt->execute([$transactionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $bookId = $row['book_id'];
            $dueDate = $row['due_date'];
            
            // Calculate Fines (e.g., $1 per day overdue)
            $fine = 0.00;
            if (strtotime($returnDate) > strtotime($dueDate)) {
                $daysOverdue = (strtotime($returnDate) - strtotime($dueDate)) / (60 * 60 * 24);
                $fine = $daysOverdue * 1.00; // $1.00 per day
            }

            // Update Transaction
            $updateTx = $conn->prepare("UPDATE transactions SET return_date = ?, fine_amount = ?, status = 'returned' WHERE id = ?");
            $updateTx->execute([$returnDate, $fine, $transactionId]);

            // Increment Copies
            $updateBook = $conn->prepare("UPDATE books SET available_copies = available_copies + 1 WHERE id = ?");
            $updateBook->execute([$bookId]);

            $conn->commit();
            $msg = $fine > 0 ? "Book returned. Late fine imposed: $" . number_format($fine, 2) : "Book returned successfully.";
            sendJsonResponse("success", $msg);
        } else {
             $conn->rollBack();
             sendJsonResponse("error", "Valid transaction not found.");
        }
    } catch(PDOException $e) {
        $conn->rollBack();
        sendJsonResponse("error", "Return failed");
    }

} elseif ($action === 'my_history') {
    // View your own history
    $stmt = $conn->prepare("
        SELECT t.*, b.title, b.author 
        FROM transactions t 
        JOIN books b ON t.book_id = b.id 
        WHERE t.user_id = ? 
        ORDER BY t.issue_date DESC
    ");
    $stmt->execute([$userId]);
    sendJsonResponse("success", "History retrieved", $stmt->fetchAll(PDO::FETCH_ASSOC));

} elseif ($action === 'all_transactions') {
    // Admin views all transactions
    if (!$isAdmin) sendJsonResponse("error", "Unauthorized");
    
    $stmt = $conn->query("
        SELECT t.*, b.title as book_title, u.name as user_name, u.email as user_email
        FROM transactions t 
        JOIN books b ON t.book_id = b.id 
        JOIN users u ON t.user_id = u.id
        ORDER BY t.issue_date DESC
    ");
    sendJsonResponse("success", "All transactions retrieved", $stmt->fetchAll(PDO::FETCH_ASSOC));
} else {
    sendJsonResponse("error", "Invalid or missing action in transactions.php");
}
?>
