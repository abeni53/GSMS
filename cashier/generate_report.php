<?php
session_start();
include '../includes/db_connect.php';

if (!isset($_SESSION['cashier_id'])) {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cashier_id = $_SESSION['cashier_id'];
    $gas_id = $_POST['gas_id'];
    $liters_sold = $_POST['liters_sold'];
    $report_date = date('Y-m-d');

    $gas = $conn->query("SELECT price_per_liter FROM gas_types WHERE gas_id = $gas_id")->fetch_assoc();
    $total_amount = $liters_sold * $gas['price_per_liter'];

    $stmt = $conn->prepare("INSERT INTO daily_reports (cashier_id, gas_id, liters_sold, total_amount, report_date) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('iidds', $cashier_id, $gas_id, $liters_sold, $total_amount, $report_date);
    $stmt->execute();

    header("Location: dashboard.php?success=Report submitted!");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Report - GSMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f4f6f9;
        }
        .dashboard-header {
            background: linear-gradient(90deg, #007bff 60%, #00c6ff 100%);
            color: #fff;
            padding: 32px 0 24px 0;
            border-radius: 0 0 24px 24px;
            margin-bottom: 32px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.07);
        }
        .form-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.06);
            padding: 32px;
            max-width: 600px;
            margin: 0 auto;
        }
        .form-card h2 {
            color: #007bff;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .btn-primary {
            border-radius: 20px;
            padding: 8px 20px;
        }
        .btn-secondary {
            border-radius: 20px;
            padding: 8px 20px;
        }
    </style>
</head>
<body>
    <div class="dashboard-header text-center">
        <h1 class="display-6 fw-bold mb-2">Daily Sales Report</h1>
        <p class="lead mb-0">Submit your daily gas sales report</p>
    </div>

    <div class="container">
        <div class="form-card">
            <h2>Submit Report</h2>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Gas Type</label>
                    <select class="form-control" name="gas_id" required>
                        <?php
                        $result = $conn->query("SELECT * FROM gas_types");
                        while ($row = $result->fetch_assoc()) {
                            echo "<option value='{$row['gas_id']}'>{$row['gas_name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Liters Sold</label>
                    <input type="number" class="form-control" name="liters_sold" required>
                </div>
                <button type="submit" class="btn btn-primary">Submit Report</button>
                <a href="dashboard.php" class="btn btn-secondary ms-2">Back</a>
            </form>
        </div>
    </div>
</body>
</html>
