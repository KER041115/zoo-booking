<?php
require_once 'config/db.php';
$page_title = 'Sales Reports';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: admin_login.php');
    exit();
}

include 'includes/header.php';

// Daily Sales Report
$sql_daily = "SELECT 
                DATE(visit_date) as date,
                COUNT(*) as total_bookings,
                SUM(total) as revenue,
                SUM(quantity) as tickets_sold
              FROM bookings 
              GROUP BY DATE(visit_date)
              ORDER BY date DESC
              LIMIT 7";
$daily_result = mysqli_query($conn, $sql_daily);

// Monthly Sales Report
$sql_monthly = "SELECT 
                  DATE_FORMAT(visit_date, '%Y-%m') as month,
                  COUNT(*) as total_bookings,
                  SUM(total) as revenue,
                  SUM(quantity) as tickets_sold
                FROM bookings 
                GROUP BY DATE_FORMAT(visit_date, '%Y-%m')
                ORDER BY month DESC";
$monthly_result = mysqli_query($conn, $sql_monthly);

// Ticket Category Analysis
$sql_category = "SELECT 
                    ticket_type,
                    COUNT(*) as total_bookings,
                    SUM(quantity) as total_tickets,
                    SUM(total) as revenue
                  FROM bookings 
                  GROUP BY ticket_type
                  ORDER BY revenue DESC";
$category_result = mysqli_query($conn, $sql_category);

// Most popular category
$sql_popular = "SELECT ticket_type, SUM(quantity) as total
                FROM bookings 
                GROUP BY ticket_type 
                ORDER BY total DESC 
                LIMIT 1";
$popular_result = mysqli_query($conn, $sql_popular);
$most_popular = mysqli_fetch_assoc($popular_result);
?>

<div class="container py-4">
    <h4 class="mb-4"><i class="fas fa-chart-bar"></i> Sales Reports</h4>
    
    <!-- Most Popular Category Highlight -->
    <?php if($most_popular && $most_popular['total'] > 0): ?>
        <div class="alert alert-success text-center mb-4">
            <h5><i class="fas fa-trophy"></i> Most Popular Ticket Category</h5>
            <strong><?= $most_popular['ticket_type']; ?></strong> - 
            <?= $most_popular['total']; ?> tickets sold
        </div>
    <?php endif; ?>
    
    <!-- Daily Sales Report -->
    <div class="card shadow mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">Daily Sales Report (Last 7 Days)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Total Bookings</th>
                            <th>Tickets Sold</th>
                            <th>Revenue (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($daily_result)): ?>
                        <tr>
                            <td><?= date('d/m/Y', strtotime($row['date'])); ?></td>
                            <td><?= $row['total_bookings']; ?></td>
                            <td><?= $row['tickets_sold']; ?></td>
                            <td class="text-success fw-bold">RM <?= number_format($row['revenue'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if(mysqli_num_rows($daily_result) == 0): ?>
                        <tr>
                            <td colspan="4" class="text-center">No data available</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Monthly Sales Report -->
    <div class="card shadow mb-4">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">Monthly Sales Report</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Month</th>
                            <th>Total Bookings</th>
                            <th>Tickets Sold</th>
                            <th>Revenue (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = mysqli_fetch_assoc($monthly_result)): ?>
                        <tr>
                            <td><?= date('F Y', strtotime($row['month'] . '-01')); ?></td>
                            <td><?= $row['total_bookings']; ?></td>
                            <td><?= $row['tickets_sold']; ?></td>
                            <td class="text-success fw-bold">RM <?= number_format($row['revenue'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if(mysqli_num_rows($monthly_result) == 0): ?>
                        <tr>
                            <td colspan="4" class="text-center">No data available</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Ticket Category Analysis -->
    <div class="card shadow mb-4">
        <div class="card-header bg-info text-white">
            <h5 class="mb-0">Ticket Category Analysis</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead class="table-light">
                        <tr>
                            <th>Ticket Category</th>
                            <th>Total Bookings</th>
                            <th>Tickets Sold</th>
                            <th>Revenue (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $grand_total_tickets = 0;
                        $grand_revenue = 0;
                        while($row = mysqli_fetch_assoc($category_result)): 
                            $grand_total_tickets += $row['total_tickets'];
                            $grand_revenue += $row['revenue'];
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($row['ticket_type']); ?></td>
                            <td><?= $row['total_bookings']; ?></td>
                            <td><?= $row['total_tickets']; ?></td>
                            <td class="text-success">RM <?= number_format($row['revenue'], 2); ?></td>
                        </tr>
                        <?php endwhile; ?>
                        <?php if($grand_total_tickets > 0): ?>
                        <tr class="table-dark fw-bold">
                            <td>TOTAL</td>
                            <td>-</td>
                            <td><?= $grand_total_tickets; ?></td>
                            <td>RM <?= number_format($grand_revenue, 2); ?></td>
                        </tr>
                        <?php endif; ?>
                        <?php if(mysqli_num_rows($category_result) == 0): ?>
                        <tr>
                            <td colspan="4" class="text-center">No data available</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>