<?php
require_once 'config/db.php';
$page_title = 'User Management';

// Check if user is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header('Location: admin_login.php');
    exit();
}

include 'includes/header.php';

// Pagination variables
$limit = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Handle Edit User
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    // Get user data for editing
    $sql = "SELECT * FROM users WHERE id = ? AND role = 'customer'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_result = mysqli_stmt_get_result($stmt);
    $edit_user = mysqli_fetch_assoc($edit_result);
    mysqli_stmt_close($stmt);
}

// Update user
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_user'])) {
    $user_id = (int)$_POST['user_id'];
    $fullname = sanitize($_POST['fullname']);
    $username = sanitize($_POST['username']);
    $phone = sanitize($_POST['phone']);
    $new_password = $_POST['new_password'];
    
    $errors = [];
    if (empty($fullname)) $errors[] = 'Full name is required';
    if (empty($username)) $errors[] = 'Username is required';
    if (empty($phone)) $errors[] = 'Phone number is required';
    
    // FIXED: Changed to 8 characters to match registration
    if (!empty($new_password) && strlen($new_password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    }
    
    if (empty($errors)) {
        // Check if username already exists for other users
        $sql = "SELECT id FROM users WHERE username = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $username, $user_id);
        mysqli_stmt_execute($stmt);
        $check_result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            $_SESSION['error'] = 'Username already exists!';
        } else {
            // Update user information
            if (!empty($new_password) && strlen($new_password) >= 8) {
                // Update with new password
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $sql = "UPDATE users SET fullname = ?, username = ?, phone = ?, password = ? WHERE id = ? AND role = 'customer'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssssi", $fullname, $username, $phone, $hashed_password, $user_id);
            } else {
                // Update without changing password
                $sql = "UPDATE users SET fullname = ?, username = ?, phone = ? WHERE id = ? AND role = 'customer'";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sssi", $fullname, $username, $phone, $user_id);
            }
            
            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['success'] = 'User updated successfully!';
                unset($edit_user);
            } else {
                $_SESSION['error'] = 'Failed to update user!';
            }
        }
        mysqli_stmt_close($stmt);
    } else {
        $_SESSION['error'] = implode('<br>', $errors);
    }
    header('Location: admin_users.php');
    exit();
}

// Delete user
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $user_id = (int)$_GET['delete'];
    
    // Don't allow admin to delete themselves
    if ($user_id != $_SESSION['user_id']) {
        $sql = "DELETE FROM users WHERE id = ? AND role = 'customer'";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['success'] = 'User deleted successfully!';
        } else {
            $_SESSION['error'] = 'Failed to delete user!';
        }
        mysqli_stmt_close($stmt);
    } else {
        $_SESSION['error'] = 'You cannot delete your own admin account!';
    }
    header('Location: admin_users.php');
    exit();
}

// Get total users count
$sql = "SELECT COUNT(*) as total FROM users WHERE role = 'customer'";
$result = mysqli_query($conn, $sql);
$total_users = mysqli_fetch_assoc($result)['total'];
$total_pages = ($total_users > 0) ? ceil($total_users / $limit) : 1;

// Get users with pagination
$sql = "SELECT * FROM users WHERE role = 'customer' ORDER BY regdate DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ii", $limit, $offset);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>

<div class="container py-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h4><i class="fas fa-users"></i> User Management</h4>
        </div>
        <div class="col-md-6 text-end">
            <span class="badge bg-primary">Total Users: <?= $total_users; ?></span>
        </div>
    </div>
    
    <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Edit User Modal / Form -->
    <?php if(isset($edit_user)): ?>
    <div class="card shadow mb-4 border-primary">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0"><i class="fas fa-edit"></i> Edit User #<?= $edit_user['id']; ?></h5>
        </div>
        <div class="card-body">
            <form method="post">
                <input type="hidden" name="user_id" value="<?= $edit_user['id']; ?>">
                <input type="hidden" name="update_user" value="1">
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="fullname" class="form-control" 
                               value="<?= htmlspecialchars($edit_user['fullname']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Username *</label>
                        <input type="text" name="username" class="form-control" 
                               value="<?= htmlspecialchars($edit_user['username']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Phone Number *</label>
                        <input type="tel" name="phone" class="form-control" 
                               value="<?= htmlspecialchars($edit_user['phone']); ?>" required>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">New Password (leave blank to keep current)</label>
                        <input type="password" name="new_password" class="form-control" 
                               placeholder="Minimum 8 characters">
                        <small class="text-muted">Password must be at least 8 characters</small>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Registration Date</label>
                        <input type="text" class="form-control" 
                               value="<?= date('d/m/Y H:i', strtotime($edit_user['regdate'])); ?>" disabled>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control" 
                               value="<?= ucfirst($edit_user['role']); ?>" disabled>
                    </div>
                </div>
                
                <div class="mt-3">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update User
                    </button>
                    <a href="admin_users.php" class="btn btn-secondary">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Users Table -->
    <div class="card shadow">
        <div class="card-header bg-dark text-white">
            <h5 class="mb-0"><i class="fas fa-list"></i> Registered Customers</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Full Name</th>
                            <th>Username</th>
                            <th>Phone</th>
                            <th>Registration Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($user = mysqli_fetch_assoc($result)): ?>
                        <tr>
                            <td><?= $user['id']; ?></td>
                            <td><?= htmlspecialchars($user['fullname']); ?></td>
                            <td><?= htmlspecialchars($user['username']); ?></td>
                            <td><?= htmlspecialchars($user['phone']); ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($user['regdate'])); ?></td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="admin_users.php?edit=<?= $user['id']; ?>" 
                                       class="btn btn-sm btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="admin_users.php?delete=<?= $user['id']; ?>" 
                                       class="btn btn-sm btn-danger"
                                       onclick="return confirm('Are you sure you want to delete this user? All their bookings will also be deleted.')">
                                        <i class="fas fa-trash"></i> Delete
                                    </a>
                                    <a href="admin_user_bookings.php?user_id=<?= $user['id']; ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fas fa-ticket-alt"></i> View Bookings
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        
                        <?php if(mysqli_num_rows($result) == 0): ?>
                        <tr>
                            <td colspan="6" class="text-center">No users found</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- Pagination -->
    <?php if($total_pages > 1): ?>
        <nav aria-label="Page navigation" class="mt-4">
            <ul class="pagination justify-content-center">
                <?php if($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page-1; ?>">Previous</a>
                    </li>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <li class="page-item <?= ($i == $page) ? 'active' : ''; ?>">
                        <a class="page-link" href="?page=<?= $i; ?>"><?= $i; ?></a>
                    </li>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?page=<?= $page+1; ?>">Next</a>
                    </li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>

<?php include 'includes/footer.php'; ?>