<?php

require_once 'config/db.php';
$page_title = 'Edit Booking';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;//url
$user_id = $_SESSION['user_id'];


$sql = "SELECT * FROM bookings WHERE id = ? AND user_id = ?";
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

$tomorrow = date('Y-m-d', strtotime('+1 day'));
if ($booking['visit_date'] < $tomorrow) {
    $_SESSION['error'] = 'Cannot modify bookings less than 1 day before visit';
    header('Location: history.php');
    exit();
}

$prices = getPrices();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $visit_date = sanitize($_POST['visit_date']);
    $ticket_type = sanitize($_POST['ticket_type']);
    $quantity = (int)$_POST['quantity'];
    
    if ($visit_date < $tomorrow) {
        $error = 'Visit date must be at least tomorrow';
    } elseif (!array_key_exists($ticket_type, $prices)) {
        $error = 'Invalid ticket type';
    } elseif ($quantity < 1 || $quantity > 10) {
        $error = 'Quantity must be 1-10';
    } else {
        $total = $prices[$ticket_type] * $quantity;
        
        $sql = "UPDATE bookings SET visit_date=?, ticket_type=?, quantity=?, total=? 
                WHERE id=? AND user_id=?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssidii", 
            $visit_date, $ticket_type, $quantity, $total, $id, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'Booking updated!';
            header('Location: history.php');
            exit();
        }
        mysqli_stmt_close($stmt);
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-warning">
                    <h5 class="mb-0"><i class="fas fa-edit"></i> Edit Booking #<?= $id ?></h5>
                </div>
                <div class="card-body">
                    <?php if(isset($error)): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Visit Date</label>
                            <input type="date" name="visit_date" class="form-control" 
                                   value="<?= $booking['visit_date'] ?>" 
                                   min="<?= $tomorrow ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Ticket Type</label>
                            <select name="ticket_type" id="ticket_type" class="form-select" required>
                                <?php foreach($prices as $type => $price): ?>
                                    <option value="<?= $type ?>" data-price="<?= $price ?>"
                                        <?= ($booking['ticket_type'] == $type) ? 'selected' : '' ?>>
                                        <?= $type ?> - RM <?= number_format($price, 2) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" name="quantity" id="quantity" class="form-control" 
                                   value="<?= $booking['quantity'] ?>" min="1" max="10" required>
                        </div>
                        
                        <div class="mb-3 p-3 bg-light rounded">
                            <h5>Total: <span id="totalPrice" class="text-success">RM <?= number_format($booking['total'], 2) ?></span></h5>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-save"></i> Update Booking
                        </button>
                        <a href="history.php" class="btn btn-secondary w-100 mt-2">Cancel</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php 
$additional_scripts = '
<script>
$(document).ready(function() {
    $("#ticket_type, #quantity").on("change keyup", function() {
        var price = $("#ticket_type option:selected").data("price") || 0;
        var qty = $("#quantity").val() || 0;
        $("#totalPrice").text("RM " + (price * qty).toFixed(2));
    });
});
</script>
';
include 'includes/footer.php'; 
?>