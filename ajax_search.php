<?php
/**
 * AJAX Search for Bookings
 * Returns JSON data for live search
 */

require_once 'config/db.php';
header('Content-Type: application/json');

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    echo json_encode(array('error' => 'Unauthorized'));
    exit();
}

$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// If search term is too short, return empty
if (strlen($search) < 1) {
    echo json_encode(array('bookings' => array(), 'total' => 0));
    exit();
}

// Search query - match by customer name or ticket type
$sql = "SELECT b.id, b.visit_date, b.ticket_type, b.quantity, b.total, b.status, b.book_date,
        u.fullname, u.username 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        WHERE u.fullname LIKE ? OR u.username LIKE ? OR b.ticket_type LIKE ?
        ORDER BY b.book_date DESC 
        LIMIT 20";

$search_term = "%$search%";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "sss", $search_term, $search_term, $search_term);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$bookings = array();
$counter = 1;
while ($row = mysqli_fetch_assoc($result)) {
    $bookings[] = array(
        'row_num' => $counter++,
        'id' => $row['id'],
        'fullname' => htmlspecialchars($row['fullname']),
        'visit_date' => date('d/m/Y', strtotime($row['visit_date'])),
        'ticket_type' => htmlspecialchars($row['ticket_type']),
        'quantity' => $row['quantity'],
        'total' => number_format($row['total'], 2),
        'status' => $row['status'],
        'book_date' => date('d/m/Y', strtotime($row['book_date']))
    );
}

mysqli_stmt_close($stmt);

echo json_encode(array(
    'bookings' => $bookings,
    'total' => count($bookings)
));
?>