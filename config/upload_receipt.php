<?php
/**
 * Upload Payment Receipt Page
 * Allows customers to upload payment receipt for pending bookings
 */

require_once 'config/db.php';
require_once 'config/upload.php';
$page_title = 'Upload Payment Receipt';
include 'includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = '';
$success = '';

// Get booking information
$sql = "SELECT * FROM bookings WHERE id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $booking_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$booking = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Check if booking exists
if (!$booking) {
    header('Location: history.php');
    exit();
}

// Check if receipt can be uploaded (only pending status)
if ($booking['status'] != 'pending') {
    $_SESSION['error'] = 'Receipt can only be uploaded for pending bookings.';
    header('Location: history.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['receipt'])) {
    $upload_result = uploadReceipt($_FILES['receipt'], $booking_id);
    
    if ($upload_result['success']) {
        // Delete old receipt if exists
        if ($booking['receipt_file']) {
            deleteReceipt($booking['receipt_file']);
        }
        
        // Update database
        $update_sql = "UPDATE bookings SET receipt_file = ? WHERE id = ?";
        $update_stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($update_stmt, "si", $upload_result['filename'], $booking_id);
        
        if (mysqli_stmt_execute($update_stmt)) {
            $success = 'Receipt uploaded successfully! Admin will verify your payment.';
        } else {
            $error = 'Failed to update database.';
        }
        mysqli_stmt_close($update_stmt);
    } else {
        $error = $upload_result['message'];
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-upload"></i> Upload Payment Receipt</h5>
                </div>
                <div class="card-body">
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if($success): ?>
                        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                        <a href="history.php" class="btn btn-primary">Back to My Bookings</a>
                    <?php else: ?>
                        <!-- Booking Information -->
                        <div class="alert alert-info">
                            <strong>Booking #<?php echo str_pad($booking['id'], 5, '0', STR_PAD_LEFT); ?></strong><br>
                            Visit Date: <?php echo date('d/m/Y', strtotime($booking['visit_date'])); ?><br>
                            Ticket: <?php echo htmlspecialchars($booking['ticket_type']); ?><br>
                            Quantity: <?php echo $booking['quantity']; ?><br>
                            Total: RM <?php echo number_format($booking['total'], 2); ?>
                        </div>
                        
                        <?php if($booking['receipt_file']): ?>
                            <div class="alert alert-warning">
                                <i class="fas fa-file"></i> Previously uploaded: 
                                <?php echo htmlspecialchars($booking['receipt_file']); ?>
                                <br>Uploading a new file will replace the old one.
                            </div>
                        <?php endif; ?>
                        
                        <form method="post" enctype="multipart/form-data">
                            <div class="mb-3">
                                <label class="form-label">Payment Receipt</label>
                                <input type="file" name="receipt" class="form-control" 
                                       accept=".jpg,.jpeg,.png,.pdf" required>
                                <small class="text-muted">
                                    Allowed: JPG, PNG, PDF (Max 2MB)<br>
                                    Please upload a clear image of your payment receipt.
                                </small>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-upload"></i> Upload Receipt
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>