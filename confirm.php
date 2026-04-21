<?php
/**
 * Confirm Booking Page
 * Shows booking summary and processes final confirmation
 */

require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/upload.php';

$page_title = 'Confirm Booking';
include __DIR__ . '/includes/header.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if booking data exists
if (!isset($_SESSION['booking'])) {
    header('Location: booking.php');
    exit();
}

$booking = $_SESSION['booking'];
$user_id = $_SESSION['user_id'];
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Confirm booking
    if (isset($_POST['confirm'])) {
        $all_success = true;
        $inserted_ids = array();
        
        foreach ($booking['items'] as $item) {
            $sql = "INSERT INTO bookings (user_id, visit_date, ticket_type, quantity, total, status, book_date) 
                    VALUES (?, ?, ?, ?, ?, 'pending', NOW())";
            
            $stmt = mysqli_prepare($conn, $sql);
            
            if (!$stmt) {
                $error = "Database error: " . mysqli_error($conn);
                $all_success = false;
                break;
            }
            
            mysqli_stmt_bind_param($stmt, "issid", 
                $user_id,
                $booking['date'],
                $item['type'],
                $item['quantity'],
                $item['subtotal']
            );
            
            if (mysqli_stmt_execute($stmt)) {
                $last_booking_id = mysqli_insert_id($conn);
                $inserted_ids[] = $last_booking_id;
            } else {
                $error = "Failed to insert: " . mysqli_error($conn);
                $all_success = false;
                break;
            }
            mysqli_stmt_close($stmt);
        }
        
        if ($all_success && !empty($inserted_ids)) {
            $first_booking_id = $inserted_ids[0];
            
            // Handle receipt upload
            if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] !== UPLOAD_ERR_NO_FILE) {
                $upload_result = uploadReceipt($_FILES['receipt'], $first_booking_id);
                if ($upload_result['success']) {
                    $update_sql = "UPDATE bookings SET receipt_file = ? WHERE id = ?";
                    $update_stmt = mysqli_prepare($conn, $update_sql);
                    mysqli_stmt_bind_param($update_stmt, "si", $upload_result['filename'], $first_booking_id);
                    mysqli_stmt_execute($update_stmt);
                    mysqli_stmt_close($update_stmt);
                    $_SESSION['success'] = 'Booking confirmed! Receipt uploaded.';
                } else {
                    $_SESSION['warning'] = 'Booking saved but receipt upload failed: ' . $upload_result['message'];
                }
            } else {
                $_SESSION['success'] = 'Booking confirmed successfully!';
            }
            
            unset($_SESSION['booking']);
            unset($_SESSION['cart']);
            header('Location: history.php');
            exit();
        } else {
            if (empty($error)) {
                $error = 'Failed to save bookings. Please try again.';
            }
        }
    }
    
    // Back to cart
    if (isset($_POST['back'])) {
        unset($_SESSION['booking']);
        header('Location: booking.php');
        exit();
    }
}

$total_amount = 0;
foreach ($booking['items'] as $item) {
    $total_amount += $item['subtotal'];
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card shadow">
                <div class="card-header bg-warning text-white">
                    <h5 class="mb-0"><i class="fas fa-check-circle"></i> Confirm Your Booking</h5>
                </div>
                <div class="card-body">
                    
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <table class="table table-bordered">
                        <tr class="table-info">
                            <th colspan="4">Booking Summary</th>
                        </tr>
                        <tr>
                            <th>Visit Date:</th>
                            <td colspan="3"><?php echo date('d/m/Y', strtotime($booking['date'])); ?></td>
                        </tr>
                        <tr class="table-light">
                            <th>Ticket Type</th>
                            <th>Price (RM)</th>
                            <th>Quantity</th>
                            <th>Subtotal (RM)</th>
                        </tr>
                        <?php foreach($booking['items'] as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['type']); ?></td>
                            <td class="text-center">RM <?php echo number_format($item['price'], 2); ?></td>
                            <td class="text-center"><?php echo $item['quantity']; ?></td>
                            <td class="text-center">RM <?php echo number_format($item['subtotal'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="table-dark">
                            <th colspan="3" class="text-end">Total:</th>
                            <th class="text-center">RM <?php echo number_format($total_amount, 2); ?></th>
                        </tr>
                    </table>
                    
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i> 
                        Payment receipt is optional. You can upload later from "My Bookings" page.
                    </div>
                    
                    <form method="post" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label">Upload Payment Receipt (Optional)</label>
                            <input type="file" name="receipt" class="form-control" 
                                   accept=".jpg,.jpeg,.png,.pdf">
                            <small class="text-muted">Allowed: JPG, PNG, PDF (Max 2MB)</small>
                        </div>
                        
                        <div class="d-flex gap-2">
                            <button type="submit" name="confirm" class="btn btn-success px-4 py-2 flex-grow-1">
                                <i class="fas fa-check-circle"></i> Confirm Booking
                            </button>
                            <button type="submit" name="back" class="btn btn-secondary px-4 py-2">
                                <i class="fas fa-arrow-left"></i> Back to Cart
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>