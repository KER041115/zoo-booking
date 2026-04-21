<?php
require_once 'config/db.php';
$page_title = 'Zoo Teruntum - Ticket Booking System';
include 'includes/header.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$prices = getPrices();
$error = '';
$success = '';

$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Initialize cart session
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = array();
    foreach ($prices as $type => $price) {
        $_SESSION['cart'][$type] = 0;
    }
}

// ========== POST Request Handling ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Handle increase quantity
    if (isset($_POST['increase'])) {
        $ticket_type = $_POST['ticket_type'];
        if (isset($_SESSION['cart'][$ticket_type]) && $_SESSION['cart'][$ticket_type] < 10) {
            $_SESSION['cart'][$ticket_type]++;
        }
        header('Location: booking.php');
        exit();
    }
    
    // Handle decrease quantity
    if (isset($_POST['decrease'])) {
        $ticket_type = $_POST['ticket_type'];
        if (isset($_SESSION['cart'][$ticket_type]) && $_SESSION['cart'][$ticket_type] > 0) {
            $_SESSION['cart'][$ticket_type]--;
        }
        header('Location: booking.php');
        exit();
    }
    
    // Handle clear cart
    if (isset($_POST['clear_cart'])) {
        foreach ($prices as $type => $price) {
            $_SESSION['cart'][$type] = 0;
        }
        $success = 'Cart cleared!';
    }
    
    // Handle update cart
    if (isset($_POST['update_cart'])) {
        foreach ($prices as $type => $price) {
            $qty = isset($_POST['qty_' . $type]) ? (int)$_POST['qty_' . $type] : 0;
            if ($qty >= 0 && $qty <= 10) {
                $_SESSION['cart'][$type] = $qty;
            }
        }
        $success = 'Cart updated!';
    }
    
    // Handle confirm booking
    if (isset($_POST['confirm_booking'])) {
        $visit_date = sanitize($_POST['visit_date']);
        $today = date('Y-m-d');
        
        // Check if has items
        $has_items = false;
        foreach ($_SESSION['cart'] as $qty) {
            if ($qty > 0) {
                $has_items = true;
                break;
            }
        }
        
        if ($visit_date < $today) {
            $error = 'Cannot book past dates!';
        } elseif (!$has_items) {
            $error = 'Please select at least one ticket!';
        } else {
            $items = array();
            $total_amount = 0;
            foreach ($prices as $type => $price) {
                $qty = $_SESSION['cart'][$type];
                if ($qty > 0) {
                    $items[] = array(
                        'type' => $type,
                        'price' => $price,
                        'quantity' => $qty,
                        'subtotal' => $price * $qty
                    );
                    $total_amount += $price * $qty;
                }
            }
            
            $_SESSION['booking'] = array(
                'date' => $visit_date,
                'items' => $items,
                'total' => $total_amount
            );
            
            header('Location: confirm.php');
            exit();
        }
    }
}

// Calculate cart total
$cart_total = 0;
foreach ($prices as $type => $price) {
    $cart_total += $price * $_SESSION['cart'][$type];
}
?>

<div class="container py-4">
    <div class="row">
        <!-- User Info -->
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-user-circle"></i> Your Info</h5>
                </div>
                <div class="card-body">
                    <p><strong>Name:</strong> <?= htmlspecialchars($user['fullname']) ?></p>
                    <p><strong>Phone:</strong> <?= htmlspecialchars($user['phone']) ?></p>
                    <p><strong>Role:</strong> 
                        <span class="badge bg-primary"><?= htmlspecialchars($user['role']) ?></span>
                    </p>
                    <p><strong>Member Since:</strong> <?= date('d/m/Y', strtotime($user['regdate'])) ?></p>
                </div>
            </div>
            
            <!-- Order Summary -->
            <div class="card shadow-sm">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-receipt"></i> Order Summary</h5>
                </div>
                <div class="card-body">
                    <?php 
                    $has_items = false;
                    foreach ($prices as $type => $price):
                        $qty = $_SESSION['cart'][$type];
                        if ($qty > 0):
                            $has_items = true;
                    ?>
                        <div class="d-flex justify-content-between border-bottom py-2">
                            <span><?= $type ?></span>
                            <span><?= $qty ?> x RM <?= number_format($price, 2) ?> = <strong>RM <?= number_format($price * $qty, 2) ?></strong></span>
                        </div>
                    <?php 
                        endif;
                    endforeach; 
                    ?>
                    
                    <?php if(!$has_items): ?>
                        <div class="text-center text-muted py-3">
                            <i class="fas fa-shopping-cart"></i> No tickets selected
                        </div>
                    <?php endif; ?>
                    
                    <hr>
                    <div class="d-flex justify-content-between">
                        <strong>Total:</strong>
                        <strong class="text-success">RM <?= number_format($cart_total, 2) ?></strong>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Booking Form -->
        <div class="col-md-8">
            <?php if($error): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= htmlspecialchars($error) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= htmlspecialchars($success) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            
            <div class="card shadow-sm">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-ticket-alt"></i> Select Your Tickets</h5>
                </div>
                <div class="card-body">
                    <form method="post" id="bookingForm">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th>Ticket Category</th>
                                        <th>Price (RM)</th>
                                        <th class="text-center">Quantity</th>
                                        <th>Subtotal (RM)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($prices as $type => $price): 
                                        $current_qty = $_SESSION['cart'][$type];
                                        $subtotal = $price * $current_qty;
                                    ?>
                                    <tr>
                                        <td>
                                            <strong><?= $type ?></strong><br>
                                            <small class="text-muted">
                                                <?php
                                                $descriptions = array(
                                                    'Malaysian Adult' => 'Age 13-59',
                                                    'Malaysian Child' => 'Age 3-12',
                                                    'Malaysian Senior' => 'Age 60+',
                                                    'Foreigner Adult' => 'Age 13-59',
                                                    'Foreigner Child' => 'Age 3-12'
                                                );
                                                echo isset($descriptions[$type]) ? $descriptions[$type] : '';
                                                ?>
                                            </small>
                                        </td>
                                        <td class="text-center">RM <?= number_format($price, 2) ?></td>
                                        <td class="text-center" style="min-width: 180px;">
                                            <form method="post" style="display: inline-block;">
                                                <input type="hidden" name="ticket_type" value="<?= $type ?>">
                                                <button type="submit" name="decrease" class="btn btn-sm btn-outline-danger">-</button>
                                            </form>
                                            
                                            <input type="number" name="qty_<?= $type ?>" value="<?= $current_qty ?>" 
                                                   min="0" max="10" style="width: 70px; text-align: center; margin: 0 5px;">
                                            
                                            <form method="post" style="display: inline-block;">
                                                <input type="hidden" name="ticket_type" value="<?= $type ?>">
                                                <button type="submit" name="increase" class="btn btn-sm btn-outline-success">+</button>
                                            </form>
                                        </td>
                                        <td class="text-center">
                                            RM <?= number_format($subtotal, 2) ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                                <tfoot class="table-dark">
                                    <tr>
                                        <th colspan="3" class="text-end">Grand Total:</th>
                                        <th class="text-center">RM <?= number_format($cart_total, 2) ?></th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-between gap-2 mb-4">
                            <button type="submit" name="update_cart" class="btn btn-warning">
                                <i class="fas fa-sync-alt"></i> Update Cart
                            </button>
                            <button type="submit" name="clear_cart" class="btn btn-danger" onclick="return confirm('Clear all selected tickets?');">
                                <i class="fas fa-trash-alt"></i> Clear All
                            </button>
                        </div>
                        
                        <hr>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Visit Date *</label>
                                    <input type="date" name="visit_date" class="form-control" 
                                           min="<?= date('Y-m-d') ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" name="confirm_booking" class="btn btn-success w-100 py-2">
                            <i class="fas fa-check-circle"></i> Proceed to Checkout
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.input-group .btn {
    padding: 0.25rem 0.5rem;
}
input[type="number"] {
    -moz-appearance: textfield;
}
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
    -webkit-appearance: none;
    margin: 0;
}
</style>

<?php 
include 'includes/footer.php'; 
?>