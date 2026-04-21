<?php
require_once 'config/db.php';
$page_title = 'User Bookings';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: admin_login.php');
    exit();
}

include 'includes/header.php';

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Get user information
$sql = "SELECT * FROM users WHERE id = ? AND role = 'customer'";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_result);
mysqli_stmt_close($stmt);

if (!$user) {
    header('Location: admin_users.php');
    exit();
}

// Get user's bookings
$sql = "SELECT * FROM bookings WHERE user_id = ? ORDER BY visit_date DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$bookings = mysqli_stmt_get_result($stmt);
mysqli_stmt_close($stmt);

// Calculate statistics
$total_bookings = 0;
$total_spent = 0;
$total_tickets = 0;

$sql_stats = "SELECT COUNT(*) as bookings, SUM(total) as spent, SUM(quantity) as tickets FROM bookings WHERE user_id = ?";
$stmt = mysqli_prepare($conn, $sql_stats);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$stats_result = mysqli_stmt_get_result($stmt);
$stats = mysqli_fetch_assoc($stats_result);
mysqli_stmt_close($stmt);

$total_bookings = $stats['bookings'] ?? 0;
$total_spent = $stats['spent'] ?? 0;
$total_tickets = $stats['tickets'] ?? 0;
?>

<div class="container py-4">
    <!-- Back button -->
    <div class="mb-3">
        <a href="admin_users.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to User Management
        </a>
    </div>
    
    <!-- User Information Card -->
    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-user"></i> User Information</h5>
        </div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3">
                    <strong>Full Name:</strong><br>
                    <?= htmlspecialchars($user['fullname']); ?>
                </div>
                <div class="col-md-3">
                    <strong>Username:</strong><br>
                    <?= htmlspecialchars($user['username']); ?>
                </div>
                <div class="col-md-3">
                    <strong>Phone:</strong><br>
                    <?= htmlspecialchars($user['phone']); ?>
                </div>
                <div class="col-md-3">
                    <strong>Member Since:</strong><br>
                    <?= date('d/m/Y', strtotime($user['regdate'])); ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card text-white bg-info">
                <div class="card-body">
                    <h5 class="card-title">Total Bookings</h5>
                    <h2><?= $total_bookings; ?></h2>
                    <i class="fas fa-ticket-alt fa-2x float-end"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card text-white bg-success">
                <div class="card-body">
                    <h5 class="card-title">Total Spent</h5>
                    <h2>RM <?= number_format($total_spent, 2); ?></h2>
                    <i class="fas fa-money-bill fa-2x float-end"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-4">
            <div class="card text-white bg-warning">
                <div class="card-body">
                    <h5 class="card-title">Tickets Purchased</h5>
                    <h2><?= $total_tickets; ?></h2>
                    <i class="fas fa-paw fa-2x float-end"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Bookings Table -->
    <div class="card shadow">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="fas fa-history"></i> Booking History</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Booking ID</th>
                            <th>Visit Date</th>
                            <th>Ticket Type</th>
                            <th>Quantity</th>
                            <th>Total (RM)</th>
                            <th>Status</th>
                            <th>Booking Date</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($bookings) > 0): ?>
                            <?php while($booking = mysqli_fetch_assoc($bookings)): ?>
                            <tr>
                                <td>#<?= str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td><?= date('d/m/Y', strtotime($booking['visit_date'])); ?></td>
                                <td><?= htmlspecialchars($booking['ticket_type']); ?></td>
                                <td><?= $booking['quantity']; ?></td>
                                <td><?= number_format($booking['total'], 2); ?></td>
                                <td>
                                    <?php
                                    $status_class = '';
                                    if ($booking['status'] == 'confirmed') {
                                        $status_class = 'bg-success';
                                    } elseif ($booking['status'] == 'pending') {
                                        $status_class = 'bg-warning';
                                    } else {
                                        $status_class = 'bg-danger';
                                    }
                                    ?>
                                    <span class="badge <?= $status_class; ?>">
                                        <?= strtoupper($booking['status']); ?>
                                    </span>
                                
                                
                                <td><?= date('d/m/Y H:i', strtotime($booking['book_date'])); ?></td>
                                <td>
                                    <a href="print.php?id=<?= $booking['id']; ?>" 
                                       class="btn btn-sm btn-info" target="_blank">
                                        <i class="fas fa-print"></i> Print
                                    </a>
                                
                              
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center">No bookings found for this user</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>