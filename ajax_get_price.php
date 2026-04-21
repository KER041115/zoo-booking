<?php
require_once 'config/db.php';
header('Content-Type: application/json');

// Get parameters from AJAX request
$ticket_type = isset($_GET['ticket_type']) ? sanitize($_GET['ticket_type']) : '';
$quantity = isset($_GET['quantity']) ? (int)$_GET['quantity'] : 1;

$prices = getPrices();

// Calculate total
if (array_key_exists($ticket_type, $prices)) {
    $price = $prices[$ticket_type];
    $total = $price * $quantity;
    
    echo json_encode([
        'success' => true,
        'price' => $price,
        'quantity' => $quantity,
        'total' => $total,
        'total_formatted' => 'RM ' . number_format($total, 2)
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid ticket type'
    ]);
}
?>