<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['action']) && isset($_GET['order_id'])) {
    $order_id = $_GET['order_id'];
    $cashier_id = $_SESSION['cashier_id'];
    $action = $_GET['action'];

    if ($action == 'approve') {
        // Update order status and set 30-minute appointment
        $sql = "UPDATE orders SET status = 'Approved', cashier_id = ?, appointment_time = DATE_ADD(appointment_time, INTERVAL 30 MINUTE) WHERE order_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $cashier_id, $order_id);
        $stmt->execute();

        // Update transaction status
        $sql = "UPDATE transactions SET payment_status = 'Completed' WHERE order_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
    } elseif ($action == 'decline') {
        $sql = "UPDATE orders SET status = 'Declined' WHERE order_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $order_id);
        $stmt->execute();
    }

    header("Location: dashboard.php?success=Order $action!");
    exit;
}
?>