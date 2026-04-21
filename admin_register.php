<?php
require_once 'config/db.php';
$page_title = 'Admin Registration';
include 'includes/header.php';

if (isset($_SESSION['user_id']) && isset($_SESSION['role']) && $_SESSION['role'] == 'admin') {
    header('Location: admin_dashboard.php');
    exit();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $fullname = sanitize($_POST['fullname']);
    $username = sanitize($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = sanitize($_POST['phone']);
    
    $errors = [];
    if (empty($fullname)) $errors[] = 'Full name is required';
    if (empty($username)) $errors[] = 'Username is required';
    if (empty($password)) $errors[] = 'Password is required';


    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters'; 
    if ($password !== $confirm_password) $errors[] = 'Passwords do not match';
    if (empty($phone)) $errors[] = 'Phone number is required';
    
    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (fullname, username, password, phone, role, regdate) 
                VALUES (?, ?, ?, ?, 'admin', NOW())";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $fullname, $username, $hash, $phone);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Admin registration successful! <a href="admin_login.php">Login here</a>';
        } else {
            if (mysqli_errno($conn) == 1062) {
                $error = 'Username already exists!';
            } else {
                $error = 'Registration failed: ' . mysqli_error($conn);
            }
        }
        mysqli_stmt_close($stmt);
    } else {
        $error = implode('<br>', $errors);
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h4 class="mb-0"><i class="fas fa-user-shield"></i> Admin Registration</h4>
                </div>
                <div class="card-body p-4">
                    <?php if($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    
                    <?php if($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>
                    
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="fullname" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" 
                                   placeholder="Minimum 8 characters" required>  
                            <small class="text-muted">Password must be at least 8 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control" required>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="tel" name="phone" class="form-control" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-user-plus"></i> Register as Admin
                        </button>
                    </form>
                    
                    <hr>
                    <p class="text-center mb-0">
                        Already have an admin account? <a href="admin_login.php">Login here</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>