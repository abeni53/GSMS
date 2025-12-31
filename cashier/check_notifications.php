<?php
header('Content-Type: application/json');
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['cashier_id'])) {
    echo json_encode(['unread_count' => 0, 'notifications' => []]);
    exit;
}

$cashier_id = $_SESSION['cashier_id'];
$unread_count = $conn->query("SELECT COUNT(*) as count FROM notifications WHERE cashier_id = $cashier_id AND is_read = FALSE")->fetch_assoc()['count'];

$result = $conn->query("SELECT n.notification_id, n.message, n.created_at, o.order_id 
                       FROM notifications n 
                       JOIN orders o ON n.order_id = o.order_id 
                       WHERE n.cashier_id = $cashier_id 
                       ORDER BY n.created_at DESC LIMIT 5");
$notifications = $result->fetch_all(MYSQLI_ASSOC);

echo json_encode(['unread_count' => $unread_count, 'notifications' => $notifications]);
?>