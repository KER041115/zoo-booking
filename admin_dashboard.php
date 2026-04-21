<?php
require_once 'config/db.php';
$page_title = 'Admin Dashboard';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: admin_login.php');
    exit();
}

include 'includes/header.php';

// Get statistics
$stats = [];

// Total users
$sql = "SELECT COUNT(*) as total FROM users WHERE role = 'customer'";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);
$stats['total_users'] = $row['total'];

// Total bookings
$sql = "SELECT COUNT(*) as total FROM bookings";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);
$stats['total_bookings'] = $row['total'];

// Total revenue - FIXED: removed ?? operator
$sql = "SELECT SUM(total) as revenue FROM bookings";
$result = mysqli_query($conn, $sql);
$row = mysqli_fetch_assoc($result);
$stats['total_revenue'] = isset($row['revenue']) ? $row['revenue'] : 0;

// Recent bookings
$sql = "SELECT b.*, u.fullname 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        ORDER BY b.book_date DESC 
        LIMIT 5";
$recent_bookings = mysqli_query($conn, $sql);
?>

<div class="container-fluid py-4">
    <div class="row">
        <div class="col-12">
            <h2 class="mb-4">Welcome, <?= htmlspecialchars($_SESSION['fullname']); ?>!</h2>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-white bg-primary mb-3">
                <div class="card-body">
                    <h5 class="card-title">Total Users</h5>
                    <h2><?= $stats['total_users']; ?></h2>
                    <i class="fas fa-users fa-2x float-end"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-success mb-3">
                <div class="card-body">
                    <h5 class="card-title">Total Bookings</h5>
                    <h2><?= $stats['total_bookings']; ?></h2>
                    <i class="fas fa-ticket-alt fa-2x float-end"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-info mb-3">
                <div class="card-body">
                    <h5 class="card-title">Total Revenue</h5>
                    <h2>RM <?= number_format($stats['total_revenue'], 2); ?></h2>
                    <i class="fas fa-money-bill fa-2x float-end"></i>
                </div>
            </div>
        </div>
        
        <div class="col-md-3">
            <div class="card text-white bg-warning mb-3">
                <div class="card-body">
                    <h5 class="card-title">Admin</h5>
                    <h2><i class="fas fa-user-shield"></i></h2>
                    <i class="fas fa-shield-alt fa-2x float-end"></i>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Admin Navigation -->
    <div class="row mb-4">
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-users fa-3x text-primary mb-3"></i>
                    <h5>User Management</h5>
                    <p>Manage registered customers</p>
                    <a href="admin_users.php" class="btn btn-primary">Manage Users</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-ticket-alt fa-3x text-success mb-3"></i>
                    <h5>Booking Management</h5>
                    <p>View and manage all bookings</p>
                    <a href="admin_bookings.php" class="btn btn-success">Manage Bookings</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-chart-bar fa-3x text-info mb-3"></i>
                    <h5>Sales Reports</h5>
                    <p>View daily, monthly reports</p>
                    <a href="admin_reports.php" class="btn btn-info">View Reports</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-3 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <i class="fas fa-search fa-3x text-warning mb-3"></i>
                    <h5>Search & Filter</h5>
                    <p>Search and filter bookings</p>
                    <a href="admin_search.php" class="btn btn-warning">Search Bookings</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Bookings -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-clock"></i> Recent Bookings</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Customer</th>
                                    <th>Visit Date</th>
                                    <th>Ticket Type</th>
                                    <th>Quantity</th>
                                    <th>Total</th>
                                    <th>Booked On</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($booking = mysqli_fetch_assoc($recent_bookings)): ?>
                                <tr>
                                    <td><?= htmlspecialchars($booking['fullname']); ?></td>
                                    <td><?= date('d/m/Y', strtotime($booking['visit_date'])); ?></td>
                                    <td><?= htmlspecialchars($booking['ticket_type']); ?></td>
                                    <td><?= $booking['quantity']; ?></td>
                                    <td>RM <?= number_format($booking['total'], 2); ?></td>
                                    <td><?= date('d/m/Y H:i', strtotime($booking['book_date'])); ?></td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if(mysqli_num_rows($recent_bookings) == 0): ?>
                                <tr>
                                    <td colspan="6" class="text-center">No bookings found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>