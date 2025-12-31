<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../login.php");
    exit;
}

$cashier_id = $_SESSION['cashier_id'];

// Handle approve/decline actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['approve_order'])) {
        $order_id = $_POST['order_id'];
        $stmt = $conn->prepare("UPDATE orders SET status = 'approved', cashier_id = ? WHERE order_id = ?");
        $stmt->bind_param("ii", $cashier_id, $order_id);
        $stmt->execute();
    }
    if (isset($_POST['decline_order'])) {
        $order_id = $_POST['order_id'];
        $decline_reason = $_POST['decline_reason'];
        $stmt = $conn->prepare("UPDATE orders SET status = 'declined', decline_reason = ?, cashier_id = ? WHERE order_id = ?");
        $stmt->bind_param("sii", $decline_reason, $cashier_id, $order_id);
        $stmt->execute();
    }
    if (isset($_POST['submit_report'])) {
        $report_date = date("Y-m-d H:i:s");
        $stmt = $conn->prepare("INSERT INTO reports (cashier_id, created_at) VALUES (?, ?)");
        $stmt->bind_param("is", $cashier_id, $report_date);
        $stmt->execute();
        $report_message = "Daily report submitted successfully!";
    }
}

// Fetch pending orders
$orders = $conn->query("
    SELECT o.order_id, u.username, u.profile_pic, g.gas_name, o.liters_ordered, o.appointment_time, o.status 
    FROM orders o 
    JOIN users u ON o.user_id = u.user_id 
    JOIN gas_types g ON o.gas_id = g.gas_id 
    WHERE o.status = 'pending'
");

// Fetch all users
$users = $conn->query("SELECT user_id, username, profile_pic, email, car_type, gas_limit, created_at FROM users ORDER BY username ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cashier Dashboard - GSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #f4f6f9; }
        .navbar { background: linear-gradient(90deg, #007bff 60%, #00c6ff 100%); }
        .navbar .navbar-brand, .navbar .btn { color: #fff !important; }
        .dashboard-header {
            background: linear-gradient(90deg, #007bff 60%, #00c6ff 100%);
            color: #fff; padding: 32px 0 24px 0; border-radius: 0 0 24px 24px;
            margin-bottom: 32px; box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        }
        .card-section {
            background: #fff; border-radius: 16px; box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            padding: 32px; margin-bottom: 32px;
        }
        .table th, .table td { vertical-align: middle; }
        .table tbody tr:hover { background: #eaf4ff; }
        .btn-success, .btn-danger, .btn-primary { border-radius: 20px; padding: 6px 18px; }
        .modal-content { border-radius: 16px; }
        .section-title { color: #007bff; font-weight: 600; margin-bottom: 18px; }
        img.rounded-circle { object-fit: cover; border-radius: 50%; border: 2px solid #007bff; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark mb-0">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="#">Cashier Dashboard</a>
        <div class="d-flex">
            <a href="../logout.php" class="btn btn-danger">Logout</a>
        </div>
    </div>
</nav>

<div class="dashboard-header text-center">
    <h1 class="display-5 fw-bold mb-2">Welcome Cashier</h1>
    <p class="lead mb-0">Manage orders, daily reports, and users efficiently</p>
</div>

<div class="container">

    <!-- Pending Orders -->
    <div class="card-section">
        <h3 class="section-title">Pending Orders</h3>
        <table class="table table-hover">
            <thead class="table-primary">
                <tr>
                    <th>Order ID</th>
                    <th>User</th>
                    <th>Gas Type</th>
                    <th>Liters</th>
                    <th>Appointment</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $orders->fetch_assoc()): 
                $profile_pic = $row['profile_pic'] ?: 'default.jpg';
                $profile_path = "../uploads/" . $profile_pic;
            ?>
                <tr>
                    <td><?= htmlspecialchars($row['order_id']) ?></td>
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="<?= htmlspecialchars($profile_path) ?>" alt="User Pic" class="rounded-circle me-2" width="40" height="40">
                            <span><?= htmlspecialchars($row['username']) ?></span>
                        </div>
                    </td>
                    <td><?= htmlspecialchars($row['gas_name']) ?></td>
                    <td><?= htmlspecialchars($row['liters_ordered']) ?></td>
                    <td><?= htmlspecialchars($row['appointment_time']) ?></td>
                    <td>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="order_id" value="<?= $row['order_id'] ?>">
                            <button type="submit" name="approve_order" class="btn btn-success btn-sm">Approve</button>
                        </form>
                        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#declineModal<?= $row['order_id'] ?>">Decline</button>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Decline Modals -->
    <?php $orders->data_seek(0); while ($row = $orders->fetch_assoc()): ?>
    <div class="modal fade" id="declineModal<?= $row['order_id'] ?>" tabindex="-1" aria-labelledby="declineModalLabel<?= $row['order_id'] ?>" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="declineModalLabel<?= $row['order_id'] ?>">Decline Order #<?= $row['order_id'] ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="order_id" value="<?= $row['order_id'] ?>">
                    <div class="mb-3">
                        <label for="decline_reason" class="form-label">Reason for Declining</label>
                        <textarea name="decline_reason" class="form-control" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" name="decline_order" class="btn btn-danger">Decline Order</button>
                </div>
            </form>
        </div>
    </div>
    <?php endwhile; ?>

    <!-- Users Section -->
    <div class="card-section">
        <h3 class="section-title">Users List</h3>
        <table class="table table-hover">
            <thead class="table-primary">
                <tr>
                    <th>User ID</th>
                    <th>Profile Pic</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Car Type</th>
                    <th>Gas Limit</th>
                    <th>Registered Date</th>
                </tr>
            </thead>
            <tbody>
            <?php
            while ($row = $users->fetch_assoc()):
                $profile_pic = $row['profile_pic'] ?: 'default.jpg';
                $profile_path = "../uploads/" . $profile_pic;
            ?>
                <tr>
                    <td><?= $row['user_id'] ?></td>
                    <td><img src="<?= htmlspecialchars($profile_path) ?>" alt="User Pic" class="rounded-circle" width="40" height="40"></td>
                    <td><?= htmlspecialchars($row['username']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['car_type']) ?></td>
                    <td><?= htmlspecialchars($row['gas_limit']) ?></td>
                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- Gas Price & Daily Report -->
    <div class="row mb-4">
        <div class="col-md-6">
            <div class="card-section">
                <h3 class="section-title">Post Daily Gas Prices</h3>
                <a href="post_prices.php" class="btn btn-primary">Update Gas Prices</a>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card-section">
                <h3 class="section-title">Submit Daily Report</h3>
                <form method="POST">
                    <button type="submit" name="submit_report" class="btn btn-primary">Submit Report</button>
                </form>
                <?php if (!empty($report_message)) echo "<div class='alert alert-success mt-2'>{$report_message}</div>"; ?>
            </div>
        </div>
    </div>

    <!-- Notifications -->
    <div class="card-section">
        <h3 class="section-title">Notifications</h3>
        <div id="notifications">
            <?php
            $notif = $conn->query("SELECT message, created_at FROM notifications WHERE cashier_id = $cashier_id ORDER BY created_at DESC LIMIT 5");
            if ($notif->num_rows > 0) {
                while ($row = $notif->fetch_assoc()) {
                    echo "<div class='alert alert-info mb-2'>{$row['message']} <small class='text-muted d-block'>{$row['created_at']}</small></div>";
                }
            } else {
                echo "<div class='alert alert-secondary'>No notifications yet.</div>";
            }
            ?>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
