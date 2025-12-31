<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['admin_id']) || !$conn->query("SELECT is_master FROM admins WHERE admin_id = " . $_SESSION['admin_id'])->fetch_assoc()['is_master']) {
    header("Location: ../login.php");
    exit;
}

if (isset($_GET['cashier_id'])) {
    $cashier_id = $_GET['cashier_id'];
    $sql = "DELETE FROM cashiers WHERE cashier_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $cashier_id);
    $stmt->execute();
    header("Location: dashboard.php?success=Cashier deleted!");
    exit;
}
?>