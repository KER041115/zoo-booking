<?php
/**
 * User Registration Page - Pure PHP Validation
 * No HTML5 required attributes, all validation done by PHP
 */

require_once 'config/db.php';
$page_title = 'Register';
include 'includes/header.php';

// Initialize variables to keep entered values
$fullname = '';
$username = '';
$phone = '';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    
    // Get form data
    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $phone = trim($_POST['phone']);
    
    // Array to store all error messages
    $errors = array();
    
    // ========== PHP VALIDATION - Check if fields are empty ==========
    
    if (empty($fullname)) {
        $errors[] = 'Full name is required';
    }
    
    if (empty($username)) {
        $errors[] = 'Username is required';
    }
    
    if (empty($password)) {
        $errors[] = 'Password is required';
    }
    
    if (empty($confirm_password)) {
        $errors[] = 'Please confirm your password';
    }
    
    if (empty($phone)) {
        $errors[] = 'Phone number is required';
    }
    
    // Check if passwords match (only if both are not empty)
    if (!empty($password) && !empty($confirm_password) && $password !== $confirm_password) {
        $errors[] = 'Passwords do not match';
    }
    
    // Check password length (only if password is not empty)
    if (!empty($password) && strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters';
    }
    
    // ========== IF NO ERRORS, REGISTER USER ==========
    
    if (empty($errors)) {
        // Hash the password
        $hash = password_hash($password, PASSWORD_DEFAULT);
        
        // Insert into database
        $sql = "INSERT INTO users (fullname, username, password, phone, role, regdate) 
                VALUES (?, ?, ?, ?, 'customer', NOW())";
        
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssss", $fullname, $username, $hash, $phone);
        
        if (mysqli_stmt_execute($stmt)) {
            // Registration successful
            $_SESSION['success'] = 'Registration successful! Please login.';
            header('Location: login.php');
            exit();
        } else {
            // Check for duplicate username
            if (mysqli_errno($conn) == 1062) {
                $error = 'Username already exists! Please choose another one.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
        mysqli_stmt_close($stmt);
    } else {
        // Combine all error messages
        $error = implode('<br>', $errors);
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-header bg-success text-white text-center">
                    <h4 class="mb-0"><i class="fas fa-user-plus"></i> Create Account</h4>
                </div>
                <div class="card-body p-4">
                    
                    <!-- Display PHP error message -->
                    <?php if($error): ?>
                        <div class="alert alert-danger">
                            <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Form WITHOUT HTML5 required attributes -->
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="fullname" class="form-control" 
                                   value="<?php echo htmlspecialchars($fullname); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" 
                                   value="<?php echo htmlspecialchars($username); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control">
                            <small class="text-muted">Minimum 8 characters</small>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <input type="password" name="confirm_password" class="form-control">
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Phone Number</label>
                            <input type="text" name="phone" class="form-control" 
                                   value="<?php echo htmlspecialchars($phone); ?>">
                        </div>
                        
                        <button type="submit" class="btn btn-success w-100 py-2">
                            <i class="fas fa-user-plus"></i> Register
                        </button>
                    </form>
                    
                    <hr>
                    <p class="text-center mb-0">
                        Already have an account? <a href="login.php">Login here</a>
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>