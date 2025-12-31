<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['cashier_id']) || !isset($_POST['notification_id'])) exit;

$notification_id = $_POST['notification_id'];
$cashier_id = $_SESSION['cashier_id'];

$sql = "UPDATE notifications SET is_read = TRUE WHERE notification_id = ? AND cashier_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $notification_id, $cashier_id);
$stmt->execute();
?>