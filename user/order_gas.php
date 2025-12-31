<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['user_id'])) header("Location: ../login.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $gas_id = $_POST['gas_id'];
    $liters = $_POST['liters'];
    $appointment_time = $_POST['appointment_time'];
    
    // Calculate amount
    $gas = $conn->query("SELECT price_per_liter FROM gas_types WHERE gas_id = $gas_id")->fetch_assoc();
    $amount = $liters * $gas['price_per_liter'];
    
    // Insert order
    $sql = "INSERT INTO orders (user_id, gas_id, liters_ordered, appointment_time) VALUES (?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiis", $user_id, $gas_id, $liters, $appointment_time);
    $stmt->execute();
    
    // Insert transaction
    $order_id = $conn->insert_id;
    $sql = "INSERT INTO transactions (order_id, user_id, amount_paid) VALUES (?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iid", $order_id, $user_id, $amount);
    $stmt->execute();
    
    // Create notification for cashier
    $cashiers = $conn->query("SELECT cashier_id FROM cashiers");
    while ($cashier = $cashiers->fetch_assoc()) {
        $message = "New order #$order_id from $liters liters of gas placed.";
        $sql = "INSERT INTO notifications (cashier_id, order_id, message) VALUES (?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $cashier['cashier_id'], $order_id, $message);
        $stmt->execute();
    }
    
    header("Location: dashboard.php?success=Order placed!");
}
?>