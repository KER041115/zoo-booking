<?php

require_once 'config/db.php';
$page_title = 'Print Ticket';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = $_SESSION['user_id'];

$sql = "SELECT b.*, u.fullname, u.phone 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        WHERE b.id = ? AND b.user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$booking) {
    header('Location: history.php');
    exit();
}
?>

<style>
@media print {
    .navbar, .footer, .btn { display: none !important; }
    .ticket { border: 2px dashed #28a745; padding: 30px; }
}
</style>

<div class="container py-4">
    <div class="text-center mb-3 no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print Ticket
        </button>
        <a href="history.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>
    
    <div class="ticket" style="border: 2px dashed #28a745; padding: 30px; max-width: 600px; margin: 0 auto;">
        <div class="text-center border-bottom pb-3 mb-3">
            <h2 class="text-success">🐘 Zoo Teruntum</h2>
            <h4>Entry Ticket</h4>
        </div>
        
        <table class="table table-borderless">
            <tr><th>Booking ID:</th><td>#<?= str_pad($booking['id'], 5, '0', STR_PAD_LEFT) ?></td></tr>
            <tr><th>Name:</th><td><?= htmlspecialchars($booking['fullname']) ?></td></tr>
            <tr><th>Phone:</th><td><?= htmlspecialchars($booking['phone']) ?></td></tr>
            <tr><th>Visit Date:</th><td><?= date('d/m/Y', strtotime($booking['visit_date'])) ?></td></tr>
            <tr><th>Ticket Type:</th><td><?= htmlspecialchars($booking['ticket_type']) ?></td></tr>
            <tr><th>Quantity:</th><td><?= $booking['quantity'] ?></td></tr>
            <tr><th>Total Paid:</th><td><h4 class="text-success">RM <?= number_format($booking['total'], 2) ?></h4></td></tr>
        </table>
        
        <div class="text-center border-top pt-3">
            <p>Please present this ticket at the entrance</p>
            <p class="mb-0"><small>Thank you for visiting Zoo Teruntum!</small></p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>