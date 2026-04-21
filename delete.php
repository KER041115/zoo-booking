<?php
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;//url
$user_id = $_SESSION['user_id'];

$sql = "DELETE FROM bookings WHERE id = ? AND user_id = ?";


$stmt = mysqli_prepare($conn, $sql);


mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);

mysqli_stmt_execute($stmt);

mysqli_stmt_close($stmt);

$_SESSION['success'] = 'Booking deleted!';
header('Location: history.php');
exit();
?>