<?php
/**
 * Admin Booking Management
 * Allows admin to view and manage all bookings
 */

require_once 'config/db.php';
$page_title = 'Booking Management';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: admin_login.php');
    exit();
}

include 'includes/header.php';

// Update booking status
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_status'])) {
        $booking_id = (int)$_POST['booking_id'];
        $new_status = sanitize($_POST['status']);
        
        $valid_statuses = array('pending', 'paid', 'confirmed');
        if (in_array($new_status, $valid_statuses)) {
            $sql = "UPDATE bookings SET status = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "si", $new_status, $booking_id);
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success'] = 'Booking status updated to ' . strtoupper($new_status) . '!';
            }
            mysqli_stmt_close($stmt);
        }
        header('Location: admin_bookings.php');
        exit();
    }
    
    // Verify receipt
    if (isset($_POST['verify_receipt'])) {
        $booking_id = (int)$_POST['booking_id'];
        $sql = "UPDATE bookings SET status = 'paid' WHERE id = ? AND status = 'pending'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $booking_id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Receipt verified! Status updated to PAID.';
        }
        mysqli_stmt_close($stmt);
        header('Location: admin_bookings.php');
        exit();
    }
    
    // Confirm booking
    if (isset($_POST['confirm_booking'])) {
        $booking_id = (int)$_POST['booking_id'];
        $sql = "UPDATE bookings SET status = 'confirmed' WHERE id = ? AND status = 'paid'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $booking_id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Booking confirmed!';
        }
        mysqli_stmt_close($stmt);
        header('Location: admin_bookings.php');
        exit();
    }
}

// Get all bookings with user details
$sql = "SELECT b.*, u.fullname, u.username, u.phone 
        FROM bookings b 
        JOIN users u ON b.user_id = u.id 
        ORDER BY b.book_date DESC";
$result = mysqli_query($conn, $sql);
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h4><i class="fas fa-ticket-alt"></i> Booking Management</h4>
        </div>
    </div>
    
    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success"><?php echo $_SESSION['success']; unset($_SESSION['success']); ?></div>
    <?php endif; ?>
    
    <div class="table-responsive">
        <table class="table table-bordered table-striped">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Booking ID</th>
                    <th>Customer Name</th>
                    <th>Visit Date</th>
                    <th>Ticket Type</th>
                    <th>Quantity</th>
                    <th>Total (RM)</th>
                    <th>Status</th>
                    <th>Receipt</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php $counter = 1; while($booking = mysqli_fetch_assoc($result)): ?>
                <tr>
                    <td><?php echo $counter++; ?></td>
                    <td>#<?php echo str_pad($booking['id'], 4, '0', STR_PAD_LEFT); ?></td>
                    <td><?php echo htmlspecialchars($booking['fullname']); ?></td>
                    <td><?php echo date('d/m/Y', strtotime($booking['visit_date'])); ?></td>
                    <td><?php echo htmlspecialchars($booking['ticket_type']); ?></td>
                    <td><?php echo $booking['quantity']; ?></td>
                    <td><?php echo number_format($booking['total'], 2); ?></td>
                    <td>
                        <?php
                        $status_class = getStatusClass($booking['status']);
                        $status_text = getStatusText($booking['status']);
                        ?>
                        <span class="badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                    </td>
                    <td>
                        <?php if($booking['receipt_file']): ?>
                            <a href="uploads/receipts/<?php echo $booking['receipt_file']; ?>" target="_blank" 
                               class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View
                            </a>
                        <?php else: ?>
                            <span class="text-muted">No receipt</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <div class="btn-group-vertical" role="group">
                            <?php if($booking['status'] == 'pending'): ?>
                                <form method="post" class="mb-1">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" name="verify_receipt" class="btn btn-sm btn-warning w-100">
                                        <i class="fas fa-check-double"></i> Verify Receipt
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <?php if($booking['status'] == 'paid'): ?>
                                <form method="post" class="mb-1">
                                    <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                    <button type="submit" name="confirm_booking" class="btn btn-sm btn-success w-100">
                                        <i class="fas fa-check-circle"></i> Confirm Booking
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="post">
                                <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                <select name="status" class="form-select form-select-sm mb-1">
                                    <option value="pending" <?php echo ($booking['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                                    <option value="paid" <?php echo ($booking['status'] == 'paid') ? 'selected' : ''; ?>>Paid</option>
                                    <option value="confirmed" <?php echo ($booking['status'] == 'confirmed') ? 'selected' : ''; ?>>Confirmed</option>
                                </select>
                                <button type="submit" name="update_status" class="btn btn-sm btn-primary w-100">
                                    <i class="fas fa-save"></i> Update Status
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'includes/footer.php'; ?>