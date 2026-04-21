<?php
require_once 'config/db.php';
$page_title = 'My Bookings';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

$sql = "SELECT * FROM bookings WHERE user_id = ? ORDER BY visit_date DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$success = '';
if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

$error = '';
if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>

<div class="container py-4">
    <h4 class="mb-3"><i class="fas fa-history"></i> My Booking History</h4>
    
    <?php if($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= $success ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if(mysqli_num_rows($result) == 0): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            You haven't made any bookings yet. <a href="booking.php" class="alert-link">Book now!</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-bordered table-striped" id="bookingTable">
                <thead class="table-success">
                    <tr>
                        <th>Visit Date</th>
                        <th>Ticket Type</th>
                        <th>Quantity</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Receipt</th>
                        <th>Booked On</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= date('d/m/Y', strtotime($row['visit_date'])) ?></td>
                        <td><?= htmlspecialchars($row['ticket_type']) ?></td>
                        <td><?= $row['quantity'] ?></td>
                        <td><strong>RM <?= number_format($row['total'], 2) ?></strong></td>
                        <td>
                            <?php
                            $status_class = '';
                            $status_text = '';
                            if ($row['status'] == 'confirmed') {
                                $status_class = 'bg-success';
                                $status_text = 'Confirmed';
                            } elseif ($row['status'] == 'paid') {
                                $status_class = 'bg-info';
                                $status_text = 'Paid (Awaiting Confirmation)';
                            } else {
                                $status_class = 'bg-warning';
                                $status_text = 'Pending';
                            }
                            ?>
                            <span class="badge <?= $status_class; ?>"><?= $status_text; ?></span>
                        </td>
                        <td>
                            <?php if($row['receipt_file']): ?>
                                <a href="uploads/receipts/<?= $row['receipt_file']; ?>" target="_blank" 
                                   class="btn btn-sm btn-info">
                                    <i class="fas fa-eye"></i> View
                                </a>
                            <?php else: ?>
                                <span class="text-muted">Not uploaded</span>
                            <?php endif; ?>
                        </td>
                        <td><?= date('d/m/Y', strtotime($row['book_date'])) ?></td>
                        <td>
                            <?php if($row['status'] == 'pending'): ?>
                                <a href="upload_receipt.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-upload"></i> Upload Receipt
                                </a>
                            <?php endif; ?>
                            <a href="edit.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-warning">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="delete.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-danger" 
                               onclick="return confirm('Delete this booking?')">
                                <i class="fas fa-trash"></i> Delete
                            </a>
                            <a href="print.php?id=<?= $row['id'] ?>" class="btn btn-sm btn-info" target="_blank">
                                <i class="fas fa-print"></i> Print
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>